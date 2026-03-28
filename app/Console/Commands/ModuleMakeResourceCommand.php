<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use InvalidArgumentException;

// php artisan module:resource <module> <name>
class ModuleMakeResourceCommand extends Command
{
    protected $signature = 'module:resource {module} {name}';
    protected $description = 'Generate API Resource inside module';

    public function handle(): int
    {
        $module = Str::studly($this->argument('module'));
        $name = Str::studly($this->argument('name'));

        $modulePath = app_path("Modules/{$module}");

        if (!File::exists($modulePath)) {
            throw new InvalidArgumentException(
                "Module '{$module}' does not exist. Please make sure the directory app/Modules/{$module} exists."
            );
        }

        $resourceNamespace = "App\\Modules\\{$module}\\Http\\Resources";
        $resourcePath = "{$modulePath}/Http/Resources/{$name}Resource.php";

        if (File::exists($resourcePath)) {
            throw new InvalidArgumentException(
                "Resource '{$name}Resource' already exists in module '{$module}'."
            );
        }

        if (!File::exists("{$modulePath}/Http/Resources")) {
            File::makeDirectory("{$modulePath}/Http/Resources", 0755, true);
        }

        $this->call('make:resource', [
            'name' => "{$resourceNamespace}\\{$name}Resource",
        ]);

        $this->info("Resource {$name}Resource has been successfully created in module '{$module}'.");

        return Command::SUCCESS;
    }
}
