<?php

namespace App\Http\Controllers;

use App\Models\DesignRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * "Make a new design" (website plan task 17) and "Jewellery makeover"
 * (task 24): the customer describes the piece and may add photos; staff cost
 * it in the pricing engine and send a quote with a validity date.
 */
class DesignRequestController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'kind' => 'required|in:custom,makeover',
            'name' => 'required|string|max:120',
            'email' => 'required|email|max:190',
            'phone' => 'required|string|max:30',
            'jewellery_type' => 'nullable|string|max:40',
            'metal' => 'nullable|in:yellow,white,rose,silver',
            'purity' => 'nullable|in:14,18,22,24',
            'approx_weight_g' => 'nullable|numeric|min:0|max:2000',
            'diamond_origin' => 'nullable|in:lab_grown,natural,none',
            'diamond_size' => 'nullable|string|max:40',
            'budget' => 'nullable|integer|min:0|max:100000000',
            'details' => 'required_if:kind,makeover|nullable|string|max:3000',
            'photos' => 'nullable|array|max:4',
            'photos.*' => 'image|mimes:jpg,jpeg,png,webp|max:6144',
        ]);

        $photos = [];
        foreach ($request->file('photos', []) as $file) {
            // Extension from the bytes, not the upload name.
            $name = 'd'.now()->format('YmdHis').'-'.Str::random(6).'.'.$file->extension();
            $file->move(public_path('images/repairs'), $name);
            $photos[] = 'images/repairs/'.$name;
        }

        DesignRequest::create(collect($data)->except('photos')->all() + [
            'photos' => $photos,
            'user_id' => $request->user()?->id,
            'status' => 'new',
        ]);

        return response()->json([
            'ok' => true,
            'message' => $data['kind'] === 'makeover'
                ? 'Thank you. Our atelier will study your piece and send a quote within 2 working days.'
                : 'Thank you. We will cost your design and send a quote within 2 working days.',
        ], 201);
    }
}
