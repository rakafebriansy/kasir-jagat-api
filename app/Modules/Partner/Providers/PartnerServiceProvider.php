<?php

namespace App\Modules\Partner\Providers;

use Illuminate\Support\ServiceProvider;

class PartnerServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {

        $viewPath = __DIR__ . '/../Resources/views';
        if (is_dir($viewPath)) {
            $this->loadViewsFrom($viewPath, strtolower('Partner'));
        }

        $this->loadMigrationsFrom(
            __DIR__ . '/../database/migrations'
        );
    }
}