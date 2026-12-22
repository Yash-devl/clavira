<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Log;

/**
 * Not a schema change: takes a database backup during the deploy.
 *
 * The live server has no working scheduler and no shell, and every deploy runs
 * `migrate --force`, so a migration is the one hook that runs on the server
 * itself. The dump goes to storage/backups (outside the web root, never in
 * git); /api/health reports its date and size.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (app()->runningUnitTests()) {
            return;
        }

        $code = Artisan::call('clavira:backup');
        Log::info('Deploy-time database backup', ['exit' => $code, 'output' => trim(Artisan::output())]);
    }

    public function down(): void
    {
        // Nothing to undo: the backup file is kept.
    }
};
