<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;

/**
 * Not a schema change. Vikash (25 Dec 2026): the storefront shows the CAD
 * designs, with the older products and their photos hidden.
 *
 * - Every active product is switched off (active = false), except the Oval Lab
 *   Grown Ring, which is CAD design SR-61 (confirmed by Vikash).
 * - That ring's older photos are taken off and SR-61's CAD picture becomes its
 *   only photo.
 *
 * Nothing is deleted for good: a database backup is taken first (and if it
 * fails, this stops), the switched-off product ids and the ring's removed photo
 * rows are kept in storage/app/cad-switch-2026-12-25.json, and down() puts
 * both back. A single product can also be switched back on in Admin > Products.
 */
return new class extends Migration
{
    private const KEEP = 'oval-lab-grown-ring';

    private const RING_PHOTO = 'images/cad/SR-61.jpg';

    private function record(): string
    {
        return storage_path('app/cad-switch-2026-12-25.json');
    }

    public function up(): void
    {
        if (! app()->runningUnitTests() && Artisan::call('clavira:backup') !== 0) {
            throw new RuntimeException('Backup before hiding the older products failed: '.trim(Artisan::output()));
        }

        DB::transaction(function () {
            $hidden = DB::table('products')->where('active', true)->where('slug', '!=', self::KEEP)->pluck('id')->all();

            $ring = DB::table('products')->where('slug', self::KEEP)->first();
            $photos = $ring ? DB::table('product_images')->where('product_id', $ring->id)->get()->map(fn ($r) => (array) $r)->all() : [];

            if (! $hidden && ! $photos) {
                return; // a fresh database: nothing to hide
            }

            File::ensureDirectoryExists(dirname($this->record()));
            File::put($this->record(), json_encode(['hidden_product_ids' => $hidden, 'ring_photos' => $photos], JSON_PRETTY_PRINT));
            Log::info('CAD switch: hiding older products', ['count' => count($hidden), 'ring_photos' => count($photos)]);

            DB::table('products')->whereIn('id', $hidden)->update(['active' => false, 'updated_at' => now()]);

            if ($ring) {
                DB::table('product_images')->where('product_id', $ring->id)->delete();
                DB::table('product_images')->insert([
                    'product_id' => $ring->id,
                    'path' => self::RING_PHOTO,
                    'is_primary' => true,
                    'sort_order' => 0,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        });
    }

    public function down(): void
    {
        if (! File::exists($this->record())) {
            return;
        }
        $saved = json_decode(File::get($this->record()), true) ?: [];

        DB::transaction(function () use ($saved) {
            DB::table('products')->whereIn('id', $saved['hidden_product_ids'] ?? [])->update(['active' => true, 'updated_at' => now()]);

            if ($photos = $saved['ring_photos'] ?? []) {
                DB::table('product_images')->where('product_id', $photos[0]['product_id'])->where('path', self::RING_PHOTO)->delete();
                DB::table('product_images')->insert($photos);
            }
        });
    }
};
