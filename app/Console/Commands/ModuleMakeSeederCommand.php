<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use InvalidArgumentException;

// php artisan module:seeder <module> <name>
class ModuleMakeSeederCommand extends Command
{
    protected $signature = 'module:seeder {module} {name}';
    protected $description = 'Generate seeder inside module';

    public function handle()
    {
        $module = ucfirst($this->argument('module'));
        $name = ucfirst($this->argument('name'));

        $modulePath = app_path("Modules/{$module}");

        if (!File::exists($modulePath)) {
            throw new InvalidArgumentException(
                "Module '{$module}' does not exist. Please make sure the directory app/Modules/{$module} exists."
            );
        }

        $seederFile = app_path("Modules/{$module}/database/seeders/{$name}.php");

        if (File::exists($seederFile)) {
            throw new InvalidArgumentException(
                "Seeder '{$name}' already exists in module '{$module}'."
            );
        }

        $this->call('make:seeder', [
            'name' => "{$name}Seeder",
        ]);

        $from = base_path("database/seeders/{$name}.php");
        $to = app_path("Modules/{$module}/database/seeders/{$name}.php");

        File::ensureDirectoryExists(dirname($to));
        File::move($from, $to);

        $content = File::get($to);
        $content = str_replace(
            'namespace Database\\Seeders;',
            "namespace App\\Modules\\{$module}\\Database\\Seeders;",
            $content
        );
        File::put($to, $content);

        $this->info("Seeder {$name} has been successfully created in the {$module} module.");

        return Command::SUCCESS;
    }
}
