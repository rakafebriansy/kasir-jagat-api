<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use InvalidArgumentException;

// php artisan module:migration <module> <name>
class ModuleMakeMigrationCommand extends Command
{
    protected $signature = 'module:migration {module} {name}';
    protected $description = 'Generate migration inside module';

    public function handle()
    {
        $module = ucfirst($this->argument('module'));
        $name   = $this->argument('name');

        $modulePath = app_path("Modules/{$module}");

        if (! File::exists($modulePath)) {
            throw new InvalidArgumentException(
                "Module '{$module}' does not exist. Please make sure the directory app/Modules/{$module} exists."
            );
        }

        $migrationDir = app_path("Modules/{$module}/database/migrations");

        if (File::exists($migrationDir)) {
            $duplicate = collect(File::files($migrationDir))
                ->first(fn ($file) => str_contains($file->getFilename(), $name));

            if ($duplicate) {
                throw new InvalidArgumentException(
                    "Migration '{$name}' already exists in module '{$module}'."
                );
            }
        }

        $this->call('make:migration', [
            'name'   => $name,
            '--path' => "app/Modules/{$module}/database/migrations",
        ]);

        $this->info("Migration '{$name}' has been successfully created in the {$module} module.");

        return Command::SUCCESS;
    }
}
