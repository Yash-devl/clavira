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
// A no-op until a licensed Indian feed is switched on in Admin → Settings →
// "Daily gold rate feed" (or GOLD_RATE_SOURCE_URL + GOLD_RATE_AUTO_FETCH in the
// .env). goldprice.org is refused: it ran ~13% below the Indian benchmark.
// Vikash, 28 Dec 2026: update the rate every day at 2:00 am IST. The server
// has no scheduler cron (the 02:30 backup has never run on its own), so the
// storefront also refreshes on the first visit after 2:00 am IST
// (GoldRateService::ensureFresh); whichever comes first publishes the day's rate.
Schedule::call(fn () => Artisan::call('clavira:gold-rate-fetch') === 0)
    ->name('clavira:gold-rate-fetch')
    ->dailyAt(\App\Support\GoldFeed::RUN_AT)
    ->timezone(\App\Support\GoldFeed::TIMEZONE)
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

// Gold-rate alerts (website plan task 19). They also go out the moment a rate
// is published; this daily pass catches anything a failed mail left behind.
Schedule::call(fn () => app(\App\Services\RateAlertService::class)->run() >= 0)
    ->name('clavira:rate-alerts')
    ->dailyAt('10:00')
    ->withoutOverlapping();

// Regular gold-rate update for those who opted in (at most once in 7 days;
// publishing a rate also triggers it while the server has no cron).
Schedule::call(fn () => app(\App\Services\RateAlertService::class)->weekly() >= 0)
    ->name('clavira:rate-weekly')
    ->weeklyOn(1, '10:30')
    ->withoutOverlapping();
