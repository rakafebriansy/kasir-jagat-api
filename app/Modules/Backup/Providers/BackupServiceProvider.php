<?php

namespace App\Modules\Backup\Providers;

use App\Modules\Backup\Console\Commands\RunBackup;
use Illuminate\Support\ServiceProvider;

class BackupServiceProvider extends ServiceProvider
{
    /**
     * Register services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap services.
     */
    public function boot(): void
    {
        // Load Views from modular directory
        $this->loadViewsFrom(app_path('Modules/Backup/resources/views'), 'Backup');

        // Register Artisan Console Command
        if ($this->app->runningInConsole()) {
            $this->commands([
                RunBackup::class,
            ]);
        }
    }
}
