<?php

namespace App\Http\Controllers;

use App\Models\Offer;
use App\Models\Post;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Offers (task 23) and care / news / events (task 25), as staff publish them. */
class ContentController extends Controller
{
    public function offers(): JsonResponse
    {
        return response()->json([
            'offers' => Offer::current()->orderBy('sort_order')->orderBy('ends_on')->get(),
        ]);
    }

    public function posts(Request $request): JsonResponse
    {
        $query = Post::published()->orderByDesc('published_at');
        if (array_key_exists($type = (string) $request->query('type'), Post::TYPES)) {
            $query->where('type', $type);
        }

        return response()->json([
            'posts' => $query->paginate(12, ['id', 'type', 'title', 'slug', 'excerpt', 'image', 'event_date', 'event_place', 'published_at']),
            'types' => Post::TYPES,
        ]);
    }

    public function post(string $slug): JsonResponse
    {
        return response()->json(['post' => Post::published()->where('slug', $slug)->firstOrFail()]);
    }
}
