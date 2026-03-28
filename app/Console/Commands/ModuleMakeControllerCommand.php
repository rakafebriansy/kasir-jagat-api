<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use InvalidArgumentException;

// php artisan module:controller <module> <name>
class ModuleMakeControllerCommand extends Command
{
    protected $signature = 'module:controller {module} {name}';
    protected $description = 'Generate controller inside module';

    public function handle(): int
    {
        $module = Str::studly($this->argument('module'));
        $name   = Str::studly($this->argument('name'));

        $modulePath = app_path("Modules/{$module}");

        if (! File::exists($modulePath)) {
            throw new InvalidArgumentException(
                "Module '{$module}' does not exist. Please make sure the directory app/Modules/{$module} exists."
            );
        }

        $controllerPath = app_path(
            "Modules/{$module}/Http/Controllers/{$name}Controller.php"
        );

        if (File::exists($controllerPath)) {
            throw new InvalidArgumentException(
                "Controller '{$name}Controller' already exists in module '{$module}'."
            );
        }

        $this->call('make:controller', [
            'name' => "App\\Modules\\{$module}\\Http\\Controllers\\{$name}Controller",
        ]);

        $this->info(
            "Controller {$name}Controller has been successfully created in the {$module} module."
        );

        return Command::SUCCESS;
    }
}
