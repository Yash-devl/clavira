<?php

namespace Tests\Feature;

use App\Models\Category;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DatabaseBackupTest extends TestCase
{
    use RefreshDatabase;

    private string $dir;

    protected function setUp(): void
    {
        parent::setUp();
        $this->dir = storage_path('backups');
        foreach (glob($this->dir.'/clavira-*') ?: [] as $f) {
            @unlink($f);
        }
        @unlink($this->dir.'/latest.json');
    }

    protected function tearDown(): void
    {
        foreach (glob($this->dir.'/clavira-*') ?: [] as $f) {
            @unlink($f);
        }
        @unlink($this->dir.'/latest.json');
        parent::tearDown();
    }

    public function test_backup_runs_without_a_shell_and_is_complete(): void
    {
        Category::create(['name' => "O'Brien Rings", 'slug' => 'obrien', 'sort_order' => 1]);

        $this->artisan('clavira:backup')->assertSuccessful();

        $files = glob($this->dir.'/clavira-*.sql*');
        $this->assertCount(1, $files);

        $sql = function_exists('gzopen') ? implode('', gzfile($files[0])) : file_get_contents($files[0]);
        $this->assertStringContainsString('CREATE TABLE', $sql);
        $this->assertStringContainsString("O''Brien Rings", $sql);
        $this->assertMatchesRegularExpression('/-- Dump completed .+ \(\d+ tables, \d+ rows\)\s*$/', $sql);

        $health = $this->getJson('/api/health')->json('checks.backup');
        $this->assertSame('ok', $health['status']);
        $this->assertTrue($health['complete']);
        $this->assertGreaterThan(5, $health['tables']);
        $this->assertSame(now()->toDateString(), substr($health['taken_at'], 0, 10));
    }

    public function test_backups_stay_outside_the_web_root_and_git(): void
    {
        $this->assertStringStartsWith(storage_path(), $this->dir);
        $this->assertStringNotContainsString(public_path(), $this->dir);
        $ignored = shell_exec('git -C '.escapeshellarg(base_path()).' check-ignore -q storage/backups/x.sql.gz && echo yes');
        $this->assertSame('yes', trim((string) $ignored));
    }
}
