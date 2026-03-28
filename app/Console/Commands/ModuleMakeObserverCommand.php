<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Str;
use InvalidArgumentException;

// php artisan module:observer <module> <name>
class ModuleMakeObserverCommand extends Command
{
    protected $signature = 'module:observer
                            {module : Module name}
                            {model : Model class name}';

    protected $description = 'Create an observer inside a module and auto-register it in the module service provider';

    protected Filesystem $files;

    public function __construct(Filesystem $files)
    {
        parent::__construct();
        $this->files = $files;
    }

    public function handle(): int
    {
        $module = Str::studly($this->argument('module'));
        $model = Str::studly($this->argument('model'));

        $modulePath = app_path("Modules/{$module}");

        if (!$this->files->isDirectory($modulePath)) {
            throw new InvalidArgumentException(
                "Module '{$module}' does not exist. Please make sure the directory app/Modules/{$module} exists."
            );
        }

        $observerName = "{$model}Observer";
        $observerDir = "{$modulePath}/Observers";
        $observerFile = "{$observerDir}/{$observerName}.php";

        $this->files->ensureDirectoryExists($observerDir);

        if ($this->files->exists($observerFile)) {
            $this->error("Observer '{$observerName}' already exists.");
            return Command::FAILURE;
        }

        $this->files->put(
            $observerFile,
            $this->generateStub($module, $observerName, $model)
        );

        $this->info("✔ Observer {$observerName} created.");

        $this->registerInProvider($module, $observerName, $model);

        return Command::SUCCESS;
    }

    protected function generateStub(string $module, string $observer, string $model): string
    {
        return <<<PHP
<?php

namespace App\\Modules\\{$module}\\Observers;

use App\\Modules\\{$module}\\Models\\{$model};

class {$observer}
{
    public function created({$model} \$model): void
    {
        //
    }

    public function updated({$model} \$model): void
    {
        //
    }

    public function deleted({$model} \$model): void
    {
        //
    }
}

PHP;
    }

    protected function registerInProvider(string $module, string $observer, string $model): void
    {
        $providerPath = app_path("Modules/{$module}/{$module}ServiceProvider.php");

        if (!$this->files->exists($providerPath)) {
            $this->warn("{$module}ServiceProvider not found. Observer registration skipped.");
            return;
        }

        $content = $this->files->get($providerPath);

        $binding = "\\App\\Modules\\{$module}\\Models\\{$model}::observe("
            . "\\App\\Modules\\{$module}\\Observers\\{$observer}::class);";

        if (str_contains($content, $binding)) {
            $this->info("Observer already registered in {$module}ServiceProvider.");
            return;
        }

        $replacement = <<<PHP
public function boot(): void
    {
        {$binding}

PHP;

        $content = preg_replace(
            '/public function boot\s*\([^)]*\)\s*(?::\s*\w+)?\s*\{/',
            $replacement,
            $content,
            1
        );

        $this->files->put($providerPath, $content);

        $this->info("✔ Observer registered in {$module}ServiceProvider.");
    }
}
