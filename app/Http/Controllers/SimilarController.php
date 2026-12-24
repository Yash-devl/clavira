<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

/**
 * "Upload a photo, see similar designs" (handwritten point 5, free version).
 *
 * The image model runs in the shopper's browser (MediaPipe, public/models/
 * embedder), so no photo leaves their device and there is no paid AI service.
 * The server only keeps one small fingerprint per design: staff rebuild it
 * from Admin > Settings, and a copy built from the live catalogue ships in
 * resources/data so the search works from the first deploy.
 */
class SimilarController extends Controller
{
    public const MODEL = 'mobilenet_v3_small';

    private const STORED = 'similar/index.json';

    private const STORED_CAD = 'similar/cad-index.json';

    /** Supplier CAD designs: one picture each, named by design code. */
    public const CAD_DIR = 'images/cad';

    public static function shipped(): string
    {
        return resource_path('data/similar-index.json');
    }

    private static function read(string $stored, string $shipped): array
    {
        if (Storage::exists($stored)) {
            return json_decode(Storage::get($stored), true) ?: [];
        }

        return is_file($shipped) ? (json_decode(file_get_contents($shipped), true) ?: []) : [];
    }

    /** @return array<string, string> design code => picture path, for pictures on disk */
    public static function cadPictures(): array
    {
        $out = [];
        foreach (glob(public_path(self::CAD_DIR.'/*.{jpg,jpeg,png,webp}'), GLOB_BRACE) ?: [] as $file) {
            $code = pathinfo($file, PATHINFO_FILENAME);
            if (preg_match('/^[A-Za-z0-9_-]{1,60}$/', $code)) {
                $out[$code] = self::CAD_DIR.'/'.basename($file);
            }
        }

        return $out;
    }

    /** Fingerprints of the designs on sale, with today's name and photo. */
    public function index(): JsonResponse
    {
        $data = self::read(self::STORED, self::shipped());

        $vectors = collect($data['items'] ?? [])->pluck('v', 'slug');
        $items = Product::where('active', true)->whereIn('slug', $vectors->keys())->with('images')->get()
            ->map(fn (Product $p) => [
                'slug' => $p->slug,
                'name' => $p->name,
                'image' => $p->displayImage(),
                'image_on_stage' => $p->displayImageIsOnStage(),
                'v' => $vectors[$p->slug],
            ])->values();

        // The CAD library, checked first for an exact match. Only designs whose
        // picture is still on disk are offered.
        $pictures = self::cadPictures();
        $cad = collect(self::read(self::STORED_CAD, resource_path('data/cad-index.json'))['items'] ?? [])
            ->filter(fn ($i) => isset($pictures[$i['code'] ?? '']))
            ->map(fn ($i) => ['code' => $i['code'], 'image' => $pictures[$i['code']], 'v' => $i['v']])->values();

        return response()->json(['model' => self::MODEL, 'built_at' => $data['built_at'] ?? null, 'items' => $items, 'cad' => $cad])
            ->header('Cache-Control', 'public, max-age=600');
    }

    /** Admin: the photo of each design to fingerprint. */
    public function products(): JsonResponse
    {
        return response()->json([
            'built_at' => Storage::exists(self::STORED) ? json_decode(Storage::get(self::STORED), true)['built_at'] ?? null : null,
            'cad' => collect(self::cadPictures())->map(fn ($path, $code) => ['code' => (string) $code, 'photo' => $path])->values(),
            'products' => Product::where('active', true)->with('images')->orderBy('id')->get()
                ->map(fn (Product $p) => ['slug' => $p->slug, 'name' => $p->name, 'photo' => $p->primaryImage()])
                ->filter(fn ($p) => $p['photo'])->values(),
        ]);
    }

    /** Admin: save fingerprints worked out in the staff member's browser. */
    public function store(Request $request): JsonResponse
    {
        $d = $request->validate([
            'model' => 'required|in:'.self::MODEL,
            'items' => 'required|array|min:1|max:5000',
            'items.*.slug' => 'required|string|max:200',
            'items.*.v' => ['required', 'string', 'max:4000', 'regex:/^[A-Za-z0-9+\/]+=*$/'],
            'cad' => 'nullable|array|max:20000',
            'cad.*.code' => ['required', 'string', 'regex:/^[A-Za-z0-9_-]{1,60}$/'],
            'cad.*.v' => ['required', 'string', 'max:4000', 'regex:/^[A-Za-z0-9+\/]+=*$/'],
        ]);

        if (isset($d['cad'])) {
            Storage::put(self::STORED_CAD, json_encode([
                'model' => $d['model'],
                'built_at' => now()->toIso8601String(),
                'items' => array_map(fn ($i) => ['code' => $i['code'], 'v' => $i['v']], $d['cad']),
            ]));
        }

        Storage::put(self::STORED, json_encode([
            'model' => $d['model'],
            'built_at' => now()->toIso8601String(),
            'items' => array_map(fn ($i) => ['slug' => $i['slug'], 'v' => $i['v']], $d['items']),
        ]));

        return response()->json(['saved' => count($d['items']), 'cad_saved' => count($d['cad'] ?? [])]);
    }
}
