<?php

namespace App\Providers;

use App\Models\User;
use App\Support\AdminAccess;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Passing a non-fillable key to fill()/update()/create() silently drops
        // it. That shipped a live hole: revoke() passed is_admin (deliberately
        // not fillable, so no request body can forge it) to update(), which
        // dropped it — the endpoint returned ok, the panel showed the person
        // removed, and they kept full admin access.
        //
        // Throw on it outside production, so the next instance surfaces in a
        // test or in dev rather than as a silent no-op on the live shop. NOT in
        // production: this is a live store, and a 500 on an unaudited path is
        // worse than the drop it would be reporting.
        Model::preventSilentlyDiscardingAttributes(! $this->app->isProduction());

        // Admin requires BOTH the DB flag AND an allowlisted email (owner or
        // company domain). The flag alone is never enough — a stray/flipped
        // is_admin on any other address still cannot pass this gate.
        Gate::define('admin', fn (User $user) => $user->is_admin && AdminAccess::emailEligible($user->email));
    }
}
