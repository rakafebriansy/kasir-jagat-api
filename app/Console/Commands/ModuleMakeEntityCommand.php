<?php

namespace App\Console\Commands;

use Illuminate\Support\Facades\File;
use Illuminate\Console\Command;
use Illuminate\Support\Str;
use InvalidArgumentException;

// php artisan module:entity <module> <name>
class ModuleMakeEntityCommand extends Command
{
    protected $signature = 'module:entity {module} {name}';
    protected $description = 'Generate model, migration & seeder inside a module';

    public function handle()
    {
        $module = ucfirst($this->argument('module'));
        $name = ucfirst($this->argument('name'));
        $table = Str::snake(Str::pluralStudly($name));

        $modulePath = app_path("Modules/{$module}");

        if (!File::exists($modulePath)) {
            throw new InvalidArgumentException(
                "Module '{$module}' does not exist. Please make sure the directory app/Modules/{$module} exists."
            );
        }

        $modelPath = app_path("Modules/{$module}/Models/{$name}.php");
        if (File::exists($modelPath)) {
            throw new InvalidArgumentException(
                "Model '{$name}' already exists in module '{$module}'."
            );
        }

        $migrationDir = app_path("Modules/{$module}/database/migrations");
        if (File::exists($migrationDir)) {
            $existingMigration = collect(File::files($migrationDir))
                ->first(fn($file) => str_contains($file->getFilename(), "create_{$table}_table"));

            if ($existingMigration) {
                throw new InvalidArgumentException(
                    "Migration for table '{$table}' already exists in module '{$module}'."
                );
            }
        }

        $seederPath = app_path("Modules/{$module}/database/seeders/{$name}Seeder.php");
        if (File::exists($seederPath)) {
            throw new InvalidArgumentException(
                "Seeder '{$name}Seeder' already exists in module '{$module}'."
            );
        }

        $modelTemplate = <<<PHP
<?php

namespace App\Modules\\{$module}\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class {$name} extends Model
{
    use HasFactory;

    protected \$guarded = ['id'];
}
PHP;
        File::ensureDirectoryExists(dirname($modelPath));
        File::put($modelPath, $modelTemplate);
        $this->info("✔ Model {$name} created");

        $migrationName = "create_{$table}_table";

        $this->call('make:migration', [
            'name' => $migrationName,
            '--path' => "app/Modules/{$module}/database/migrations",
        ]);
        $this->info("✔ Migration {$migrationName} created");

        $seederName = "{$name}Seeder";

        $this->call('make:seeder', [
            'name' => $seederName,
        ]);

        $from = base_path("database/seeders/{$seederName}.php");
        $to = app_path("Modules/{$module}/database/seeders/{$seederName}.php");

        File::ensureDirectoryExists(dirname($to));
        File::move($from, $to);

        $content = File::get($to);
        $content = str_replace(
            'namespace Database\\Seeders;',
            "namespace App\\Modules\\{$module}\\Database\\Seeders;",
            $content
        );
        File::put($to, $content);

        $this->info("✔ Seeder {$seederName} created");

        $this->info(
            "Entity {$name} (model, migration, and seeder) has been successfully created in the {$module} module."
        );

        return Command::SUCCESS;
    }
}
