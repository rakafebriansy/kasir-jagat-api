<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use InvalidArgumentException;

// php artisan module:model <module> <name>
class ModuleMakeModelCommand extends Command
{
    protected $signature = 'module:model {module} {name}';
    protected $description = 'Generate model inside module';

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

        $modelFile = app_path("Modules/{$module}/Models/{$name}.php");

        if (File::exists($modelFile)) {
            throw new InvalidArgumentException(
                "Model '{$name}' already exists in module '{$module}'."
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
        File::ensureDirectoryExists(dirname($modelFile));
        File::put($modelFile, $modelTemplate);

        $this->info(
            "Model {$name} has been successfully created in the {$module} module."
        );

        return Command::SUCCESS;
    }
}
