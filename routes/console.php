<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

/*
|--------------------------------------------------------------------------
| Scheduled jobs — why these are Schedule::call and not Schedule::command
|--------------------------------------------------------------------------
|
| The live server (Hostinger Cloud) disables exec/shell_exec/proc_open for
| PHP CLI. Laravel's scheduler runs a Schedule::command() entry by building a
| shell line and handing it to Symfony Process — see Event::execute() in
| vendor/laravel/framework/.../Scheduling/Event.php, which calls
| Process::fromShellCommandline(...)->run(). Symfony Process needs proc_open,
| so on this host EVERY Schedule::command() entry fails to spawn, and
| `php artisan schedule:run` reports nothing useful while doing nothing.
|
| Schedule::call() instead produces a CallbackEvent, whose execute() is just
| $container->call($callback) — the command runs in-process, no subprocess,
| no proc_open. Hence Artisan::call() inside a closure.
|
| Keep it that way. Converting any entry below back to Schedule::command()
| silently stops it running on live; tests/Feature/ScheduleTest.php guards it.
|
| A closure has no command name of its own, so ->name() is required before
| ->withoutOverlapping() can build its mutex key.
|
| THIS STILL NEEDS ITS CRON ENTRY. None of it fires unless hPanel runs
| `schedule:run` every minute — see docs/ADMIN-ACCESS-AND-DEPLOY.md section 8.
| As of 2026-12-14 that entry has never been added, so nothing here has ever
| run on live (/api/health reports "no backup found").
*/

// Publish the day's gold rate before the storefront's first Indian visitors.
//
// WARNING: this job alone will NOT unstick the live rate. Live has served
// rate_24k 7450 dated 2026-07-15 (CatalogSeeder's fallback, source "manual")
// ever since launch, and /api/gold-rate/history is an empty series. The lazy
// ensureFresh() path calls publish() WITHOUT force, and publish() rejects any
// move beyond clavira.gold_rate.max_move (0.20). The real rate is ~12,400, a
// ~66% move against 7450, so every fetch is rejected by the sanity guard and
// logged. The guard measures against the stale value, so it locks harder the
// longer it sits. That figure is customer-facing: it drives the homepage
// ticker and the per-gram rate in every product price breakup.
//
// Unsticking it needs a ONE-OFF forced publish (or a temporarily raised
// GOLD_RATE_MAX_MOVE) against the live database. After that this job keeps it
// fresh, because day-to-day moves sit well inside 20%.
Schedule::call(fn () => Artisan::call('clavira:gold-rate-fetch') === 0)
    ->name('clavira:gold-rate-fetch')
    ->dailyAt('09:15')
    ->withoutOverlapping();

// Nightly database backup, in the quiet hours for Indian traffic.
//
// WARNING: this command cannot succeed on the current server even once the
// cron entry exists. clavira:backup dumps via mysqldump through Symfony
// Process, which is the very thing proc_open blocks. It is left scheduled on
// purpose: a daily "Database backup FAILED" line in the log is an honest
// record of an unsolved problem, and /api/health already reports the gap.
// Fixing it means a PHP-only dump (PDO, no shelling out) or relying on
// hPanel's own backups and retiring this command.
Schedule::call(fn () => Artisan::call('clavira:backup', ['--quiet-success' => true]) === 0)
    ->name('clavira:backup')
    ->dailyAt('02:30')
    ->withoutOverlapping();

// Indicative FX for NRI price display. Cheap and keyless; the storefront also
// refreshes lazily, so this is belt-and-braces rather than load-bearing.
Schedule::call(fn () => Artisan::call('clavira:fx-fetch') === 0)
    ->name('clavira:fx-fetch')
    ->dailyAt('05:45')
    ->withoutOverlapping();
