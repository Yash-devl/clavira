<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use App\Services\DatabaseDumper;

/**
 * Nightly database backup.
 *
 * Shared hosting gives no guarantee that anyone else is taking one, and the
 * catalogue, every order and every certificate live in this single database.
 * The dump is written inside storage/ (outside the web root) and old ones are
 * pruned so a forgotten cron cannot fill the disk.
 */
class BackupDatabase extends Command
{
    protected $signature = 'clavira:backup
        {--keep= : Override how many daily dumps to retain}
        {--quiet-success : Only report failures (use this on cron)}';

    protected $description = 'Dump the database to storage/backups and prune old copies';

    public function handle(): int
    {
        $dir = storage_path('backups');

        if (! is_dir($dir) && ! mkdir($dir, 0750, true) && ! is_dir($dir)) {
            return $this->bail('Could not create '.$dir);
        }

        // Plain PHP through the app's own connection (App\Services\DatabaseDumper):
        // the live server disables proc_open, so mysqldump cannot run there.
        $file = $dir.DIRECTORY_SEPARATOR.'clavira-'.date('Y-m-d-His').(function_exists('gzopen') ? '.sql.gz' : '.sql');

        try {
            $result = app(DatabaseDumper::class)->dump($file);
        } catch (\Throwable $e) {
            @unlink($file);

            return $this->bail('Dump failed: '.$e->getMessage());
        }

        if ($result['tables'] === 0 || $result['bytes'] < 200) {
            @unlink($file);

            return $this->bail('Dump came out empty.');
        }

        // What /api/health reports: date, size and counts, never contents.
        file_put_contents($dir.DIRECTORY_SEPARATOR.'latest.json', json_encode([
            'file' => basename($file),
            'completed_at' => now()->toIso8601String(),
            'tables' => $result['tables'],
            'rows' => $result['rows'],
            'bytes' => $result['bytes'],
        ], JSON_PRETTY_PRINT));

        $size = round($result['bytes'] / 1048576, 2);
        $pruned = $this->prune($dir, (int) ($this->option('keep') ?: config('backup.keep_days', 14)));

        if (! $this->option('quiet-success')) {
            $this->info('Backed up to '.basename($file)." ({$size} MB, {$result['tables']} tables, {$result['rows']} rows)".($pruned ? ", pruned {$pruned} old dump(s)" : ''));
        }

        Log::info('Database backup complete', ['file' => basename($file), 'mb' => $size, 'tables' => $result['tables'], 'rows' => $result['rows'], 'pruned' => $pruned]);

        return self::SUCCESS;
    }

    private function prune(string $dir, int $keep): int
    {
        $files = glob($dir.DIRECTORY_SEPARATOR.'clavira-*.sql*') ?: [];

        if (count($files) <= $keep) {
            return 0;
        }

        // Filenames are timestamped, so lexical order is chronological order.
        sort($files);
        $stale = array_slice($files, 0, count($files) - $keep);

        foreach ($stale as $old) {
            @unlink($old);
        }

        return count($stale);
    }

    /**
     * A backup that fails silently is the same as no backup at all, so the
     * owners are told. Mail failure is swallowed — it must not mask the real
     * error, which is already on its way to the log.
     */
    private function bail(string $message): int
    {
        $this->error($message);
        Log::error('Database backup FAILED', ['error' => $message]);

        $owners = config('admin.owners', []);

        if ($owners) {
            try {
                Mail::raw(
                    "The nightly Clavira database backup failed.\n\n{$message}\n\n"
                    ."Server time: ".now()->toDateTimeString()."\n"
                    ."Nothing on the storefront is affected, but there is no fresh backup until this is fixed.",
                    fn ($m) => $m->to($owners)->subject('Clavira backup FAILED')
                );
            } catch (\Throwable $e) {
                Log::warning('Backup failure alert could not be emailed', ['error' => $e->getMessage()]);
            }
        }

        return self::FAILURE;
    }
}
