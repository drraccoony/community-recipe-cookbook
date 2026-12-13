<?php

namespace App\Providers;

use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\Date;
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
        Date::macro('inDisplayTimezone', function () {
            /** @var CarbonInterface $this */
            return $this->copy()->setTimezone(config('cookbook.display_timezone'));
        });

        Date::macro('toDisplayString', function () {
            /** @var CarbonInterface $this */
            return $this->copy()->setTimezone(config('cookbook.display_timezone'))->format('M j, Y g:i A T');
        });

        Gate::define('access-admin', fn (User $user): bool => (bool) $user->is_admin);
    }
}
