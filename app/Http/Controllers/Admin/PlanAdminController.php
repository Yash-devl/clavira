<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DesignRequest;
use App\Models\Offer;
use App\Models\Post;
use App\Models\RateAlert;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * Admin side of the website plan's P2 features: design / makeover requests,
 * gold-rate alerts, offers, and care / news / event posts. Staff run all of
 * it without a developer.
 */
class PlanAdminController extends Controller
{
    // ---- Design and makeover requests (tasks 17, 24) ----

    public function designRequests(Request $request): JsonResponse
    {
        $query = DesignRequest::query()->latest();
        foreach (['kind', 'status'] as $f) {
            if ($v = $request->query($f)) {
                $query->where($f, $v);
            }
        }

        return response()->json([
            'requests' => $query->paginate(20),
            'new_count' => DesignRequest::where('status', 'new')->count(),
        ]);
    }

    public function updateDesignRequest(Request $request, DesignRequest $designRequest): JsonResponse
    {
        $data = $request->validate([
            'status' => 'sometimes|in:new,costing,quoted,accepted,closed',
            'quote_amount' => 'nullable|numeric|min:0',
            'quote_valid_until' => 'nullable|date|after_or_equal:today',
            'staff_notes' => 'nullable|string|max:3000',
        ]);
        $designRequest->update($data);

        return response()->json(['request' => $designRequest->fresh()]);
    }

    // ---- Gold-rate alerts (task 19) ----

    public function rateAlerts(): JsonResponse
    {
        return response()->json([
            'alerts' => RateAlert::latest()->paginate(30),
            'active' => RateAlert::where('active', true)->count(),
            'waiting_on_whatsapp' => RateAlert::where('active', true)->where('channel', 'whatsapp')->count(),
        ]);
    }

    // ---- Offers (task 23) ----

    public function offers(): JsonResponse
    {
        return response()->json(['offers' => Offer::orderByDesc('ends_on')->get()]);
    }

    public function saveOffer(Request $request, ?Offer $offer = null): JsonResponse
    {
        $data = $request->validate([
            'title' => 'required|string|max:190',
            'bank' => 'nullable|string|max:120',
            'description' => 'nullable|string|max:2000',
            'terms' => 'required|string|max:5000',
            'code' => 'nullable|string|max:40',
            'starts_on' => 'required|date',
            'ends_on' => 'required|date|after_or_equal:starts_on',
            'active' => 'boolean',
            'sort_order' => 'nullable|integer|min:0',
        ]);
        $offer = $offer?->exists ? tap($offer)->update($data) : Offer::create($data);

        return response()->json(['offer' => $offer->fresh()], $offer->wasRecentlyCreated ? 201 : 200);
    }

    public function deleteOffer(Offer $offer): JsonResponse
    {
        $offer->delete();

        return response()->json(['ok' => true]);
    }

    // ---- Care, news and events (task 25) ----

    public function posts(): JsonResponse
    {
        return response()->json(['posts' => Post::latest()->paginate(30), 'types' => Post::TYPES]);
    }

    public function savePost(Request $request, ?Post $post = null): JsonResponse
    {
        $data = $request->validate([
            'type' => 'required|in:'.implode(',', array_keys(Post::TYPES)),
            'title' => 'required|string|max:190',
            'excerpt' => 'nullable|string|max:300',
            'body' => 'nullable|string|max:50000',
            'event_date' => 'nullable|date',
            'event_place' => 'nullable|string|max:190',
            'published' => 'boolean',
            'image' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:4096',
        ]);

        if ($request->hasFile('image')) {
            $file = $request->file('image');
            $name = 'p'.now()->format('YmdHis').'-'.Str::random(6).'.'.$file->extension();
            $file->move(public_path('images/catalog/uploads'), $name);
            $data['image'] = 'images/catalog/uploads/'.$name;
        } else {
            unset($data['image']);
        }

        $publish = (bool) ($data['published'] ?? false);
        unset($data['published']);

        if (! $post?->exists) {
            $data['slug'] = $this->uniqueSlug($data['title']);
        }
        $data['published_at'] = $publish ? ($post?->published_at ?? now()) : null;

        $post = $post?->exists ? tap($post)->update($data) : Post::create($data);

        return response()->json(['post' => $post->fresh()], $post->wasRecentlyCreated ? 201 : 200);
    }

    public function deletePost(Post $post): JsonResponse
    {
        $post->delete();

        return response()->json(['ok' => true]);
    }

    private function uniqueSlug(string $title): string
    {
        $base = Str::slug($title) ?: 'post';
        $slug = $base;
        $n = 1;
        while (Post::where('slug', $slug)->exists()) {
            $slug = $base.'-'.(++$n);
        }

        return $slug;
    }
}
