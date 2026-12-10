<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Laravel\Horizon\Horizon;

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        RateLimiter::for('api', fn (Request $request) => Limit::perMinute(90)->by($request->user()->id));
        Horizon::auth(function (Request $request) {
            $user = $request->user();

            return $user && $user->email_verified_at && $user->email === config('app.horizon_operator_email') &&
                $user->organizations()->wherePivotIn('role', ['owner', 'administrator'])->exists();
        });
    }
}
