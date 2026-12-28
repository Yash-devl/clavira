<?php

namespace App\Support;

/**
 * The files behind a category's moving header (see CategoryShowcase.jsx):
 * its video, or its hand-picked ring photos. Shared by the category API and
 * by the page's <head>, which preloads the ring's front photo so it can show
 * as soon as the page draws (Vikash, 28 Dec: category pages under 2.3 s on a
 * normal phone).
 */
class Showcase
{
    /**
     * A real video for the category's header, when one has been uploaded as
     * public/images/videos/categories/{slug}.mp4 (public/images is served
     * straight from the web root, so no route is needed). Optional poster:
     * the same name with .jpg.
     */
    public static function video(string $slug): ?array
    {
        $base = "images/videos/categories/{$slug}";
        if (! is_file(public_path("{$base}.mp4"))) {
            return null;
        }

        return [
            'src' => "{$base}.mp4",
            'poster' => is_file(public_path("{$base}.jpg")) ? "{$base}.jpg" : null,
        ];
    }

    /**
     * The hand-picked photos for a category's ring, when there are any:
     * public/images/showcase/categories/{slug}/*.jpg, in file-name order, at
     * most ten. These are the sharpest studio shots of the category, picked
     * by eye, so they win over the per-piece cards. Fewer than three: none,
     * and the per-piece cards are used.
     */
    public static function curated(string $slug): array
    {
        $files = glob(public_path("images/showcase/categories/{$slug}/*.jpg")) ?: [];
        sort($files);
        $paths = array_map(fn (string $f) => "images/showcase/categories/{$slug}/".basename($f), array_slice($files, 0, 10));

        return count($paths) >= 3 ? $paths : [];
    }

    /** The photo at the front of the ring when the page opens, if it is a curated one. */
    public static function frontPhoto(string $slug): ?string
    {
        return static::video($slug) ? null : (static::curated($slug)[0] ?? null);
    }
}
