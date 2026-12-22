<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Artisan;

/**
 * Not a schema change: a fresh database backup immediately before the
 * website-plan schema changes (2026_12_21_000001 and 2026_12_22_000001),
 * which sort after this file. If the backup fails, this throws, migrate
 * stops here, and neither schema change runs.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (app()->runningUnitTests()) {
            return;
        }

        if (Artisan::call('clavira:backup') !== 0) {
            throw new RuntimeException('Backup before the website-plan schema changes failed: '.trim(Artisan::output()));
        }
    }

    public function down(): void
    {
        //
    }
};
