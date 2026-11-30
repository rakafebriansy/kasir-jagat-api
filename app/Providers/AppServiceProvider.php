<?php

namespace App\Providers;

use App\Models\PersonalAccessToken;
use Carbon\CarbonImmutable;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\ServiceProvider;
use Laravel\Sanctum\Sanctum;
use RuntimeException;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void {}

    public function boot(): void
    {
        $this->ensureTimezoneMatchesDatabase();

        $rate = config('app.rate_limit');
        Schema::defaultStringLength(191);

        RateLimiter::for('api', function (Request $request) use ($rate) {
            return Limit::perMinute($rate)->by($request->ip());
        });

        Sanctum::usePersonalAccessTokenModel(PersonalAccessToken::class);
    }

    private function ensureTimezoneMatchesDatabase(): void
    {
        $defaultConnection = config('database.default');
        $dbOffset = config("database.connections.{$defaultConnection}.timezone");
        if ($dbOffset === null) {
            return;
        }

        $appTimezone = config('app.timezone');
        if (empty($appTimezone)) {
            throw new RuntimeException('APP_TIMEZONE is not configured.');
        }

        $appOffset = CarbonImmutable::now($appTimezone)->format('P');
        if ($appOffset !== $dbOffset) {
            throw new RuntimeException("APP_TIMEZONE offset {$appOffset} does not match database session timezone {$dbOffset}.");
        }
    }
}
