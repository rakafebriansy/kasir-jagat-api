<?php

namespace App\Providers;

use App\Models\PersonalAccessToken;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\ServiceProvider;
use Laravel\Sanctum\Sanctum;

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
        $rate = config('app.rate_limit');
        Schema::defaultStringLength(191);

        RateLimiter::for('api', function (Request $request) use ($rate) {
            return Limit::perMinute($rate)->by($request->ip());
        });

        // Use custom token model that throttles last_used_at updates to once per 5 minutes
        Sanctum::usePersonalAccessTokenModel(PersonalAccessToken::class);
    }
}
