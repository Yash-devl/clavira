<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\Ranges;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Admin > Settings: show or hide each brand range on the site. */
class RangeSettingsController extends Controller
{
    public function show(): JsonResponse
    {
        return response()->json(collect(Ranges::all())->map(fn ($r, $slug) => [
            'slug' => $slug, 'name' => $r['name'], 'holds' => $r['holds'] ?? null, 'public' => (bool) ($r['public'] ?? false),
        ])->values());
    }

    public function update(Request $request): JsonResponse
    {
        $data = $request->validate(['visible' => 'required|array', 'visible.*' => 'boolean']);
        Ranges::setVisibility($data['visible']);

        return $this->show();
    }
}
