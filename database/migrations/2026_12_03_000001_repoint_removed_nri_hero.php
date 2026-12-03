<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    // 74fe279 deleted images/catalog/p54_00.jpg and repointed its uses in the
    // seeder — but seeders never run on live, so the production row for "The
    // NRI Fusion Edit" still named the deleted file. Same replacement the
    // seeder uses. No-op on any database that was seeded after that commit.
    public function up(): void
    {
        DB::table('collections')
            ->where('hero_image', 'images/catalog/p54_00.jpg')
            ->update(['hero_image' => 'images/catalog/d2-earring-03.jpg']);
    }

    public function down(): void
    {
        // The old file no longer exists; nothing to restore.
    }
};
