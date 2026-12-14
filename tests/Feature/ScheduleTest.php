<?php

namespace Tests\Feature;

use Illuminate\Console\Scheduling\CallbackEvent;
use Illuminate\Console\Scheduling\Schedule;
use Tests\TestCase;

/**
 * The live server disables exec/shell_exec/proc_open for PHP CLI.
 *
 * Laravel runs a Schedule::command() entry by building a shell line and handing
 * it to Symfony Process (Event::execute -> Process::fromShellCommandline), which
 * needs proc_open. So on this host such an entry never runs, and it fails
 * quietly: `schedule:run` exits 0 having done nothing. Schedule::call() builds a
 * CallbackEvent instead, which invokes the callback in-process.
 *
 * This is invisible locally — XAMPP allows proc_open, so a reverted entry passes
 * every manual check on a developer's machine and only dies in production.
 */
class ScheduleTest extends TestCase
{
    public function test_every_scheduled_job_runs_in_process_not_via_a_subprocess(): void
    {
        $events = app(Schedule::class)->events();

        $this->assertNotEmpty($events, 'No scheduled jobs are registered at all.');

        foreach ($events as $event) {
            $this->assertInstanceOf(
                CallbackEvent::class,
                $event,
                "Scheduled job [{$event->getSummaryForDisplay()}] is registered with "
                .'Schedule::command(), which dispatches through Symfony Process. The live '
                .'server disables proc_open, so this job would never run there. Register it '
                .'as Schedule::call(fn () => Artisan::call(...))->name(...) instead.'
            );
        }
    }

    public function test_the_expected_jobs_are_all_scheduled(): void
    {
        $scheduled = array_map(
            fn ($event) => $event->description,
            app(Schedule::class)->events()
        );

        foreach (['clavira:gold-rate-fetch', 'clavira:fx-fetch', 'clavira:backup'] as $job) {
            $this->assertContains($job, $scheduled, "[{$job}] is no longer scheduled.");
        }
    }

    /**
     * withoutOverlapping() builds its mutex key from the event name, and a
     * closure has no name of its own — Laravel throws at registration time if
     * one is missing. Asserting it here means the failure shows up as a test
     * rather than as a 500 on the first cron run.
     */
    public function test_every_job_is_named_so_overlap_protection_can_build_a_mutex(): void
    {
        foreach (app(Schedule::class)->events() as $event) {
            $this->assertNotEmpty(
                $event->description,
                'A scheduled closure has no ->name(), so withoutOverlapping() cannot key its mutex.'
            );
        }
    }
}
