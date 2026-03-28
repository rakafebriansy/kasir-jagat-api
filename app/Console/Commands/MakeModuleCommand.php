<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

// php artisan make:module <name>
class MakeModuleCommand extends Command
{
    protected $signature = 'make:module {name}';
    protected $description = 'Generate a new module structure manually';

    public function handle()
    {
        $name = Str::studly($this->argument('name'));
        $modulePath = app_path("Modules/{$name}");

        if (File::exists($modulePath)) {
            $this->error("Module '{$name}' already exists.");
            return Command::FAILURE;
        }

        $moduleType = $this->choice('Is this module intended for the Web or as an API?', ['web', 'api'], 0);

        if ($moduleType === 'api') {
            if (!file_exists(base_path('routes/api.php'))) {
                $this->info('API is not configured. Installing API features and Laravel Sanctum...');
                Artisan::call('install:api', [], $this->getOutput());
                $this->info('API features and Laravel Sanctum have been installed successfully.');
            }
        }

        $baseModulePath = app_path('Modules');
        if (!File::isDirectory($baseModulePath)) {
            File::makeDirectory($baseModulePath, 0755, true);
        }

        if (!File::isDirectory($modulePath)) {
            File::makeDirectory($modulePath, 0755, true);
        }

        $directories = [
            'Http/Controllers',
            'Models',
            'database/migrations',
            'Providers',
            'resources/views',
            'Routes'
        ];

        foreach ($directories as $dir) {
            $path = "{$modulePath}/{$dir}";
            if (!File::isDirectory($path)) {
                File::makeDirectory($path, 0755, true);
            }
        }

        $providerTemplate = <<<PHP
<?php

namespace App\\Modules\\{$name}\\Providers;

use Illuminate\Support\ServiceProvider;

class {$name}ServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {

        \$this->loadViewsFrom(
            __DIR__ . '/../Resources/views',
            strtolower('{$name}')
        );

        \$this->loadMigrationsFrom(
            __DIR__ . '/../database/migrations'
        );
    }
}
PHP;

        File::put(
            "{$modulePath}/Providers/{$name}ServiceProvider.php",
            $providerTemplate
        );

        $providersFile = base_path('bootstrap/providers.php');
        $providerClass = "App\\Modules\\{$name}\\Providers\\{$name}ServiceProvider::class,";
        $content = File::get($providersFile);

        if (!str_contains($content, $providerClass)) {
            $content = str_replace("];", "    {$providerClass}\n];", $content);
            File::put($providersFile, $content);
        }
        $useInertia = false;

        if ($moduleType === 'api') {
            $controllerTemplate = <<<PHP
<?php

namespace App\\Modules\\{$name}\\Http\\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class {$name}Controller extends Controller
{
    public function index(Request \$request)
    {
        return response()->json([
            'message' => 'API Module {$name} Loaded Successfully',
            'data' => []
        ]);
    }
}
PHP;
        } else {
            $useInertia = $this->confirm("Generate Inertia Pages for module {$name}?", true);

            if ($useInertia) {
                if (!class_exists(\Inertia\Inertia::class)) {
                    $this->info("Inertia was not detected. Executing module:setup-inertia...");
                    Artisan::call('module:setup-inertia', [], $this->getOutput());
                }

                $controllerTemplate = <<<PHP
<?php

namespace App\\Modules\\{$name}\\Http\\Controllers;

use App\Http\Controllers\Controller;
use Inertia\\Inertia;

class {$name}Controller extends Controller
{
    public function index()
    {
        return Inertia::render('{$name}/Index');
    }
}
PHP;
            } else {
                $controllerTemplate = <<<PHP
<?php

namespace App\\Modules\\{$name}\\Http\\Controllers;

use App\Http\Controllers\Controller;

class {$name}Controller extends Controller
{
    public function index()
    {
        return view('{$name}::index');
    }
}
PHP;
            }
        }

        File::put("{$modulePath}/Http/Controllers/{$name}Controller.php", $controllerTemplate);

        $routeUri = Str::kebab($name);
        $routeName = Str::snake($name);

        if ($moduleType === 'api') {
            File::put(
                "{$modulePath}/Routes/api.php",
                <<<PHP
<?php

use Illuminate\Support\Facades\Route;
use App\\Modules\\{$name}\\Http\\Controllers\\{$name}Controller;

Route::prefix('api/{$routeUri}')
    ->middleware(['api', 'auth:sanctum'])
    ->name('api.{$routeName}.')
    ->group(function () {
        Route::get('/', [{$name}Controller::class, 'index'])->name('index');
    });
PHP
            );
            File::put("{$modulePath}/Routes/web.php", "<?php\n\n// Web routes not used in API mode\n");
        } else {
            File::put(
                "{$modulePath}/Routes/web.php",
                <<<PHP
<?php

use Illuminate\Support\Facades\Route;
use App\\Modules\\{$name}\\Http\\Controllers\\{$name}Controller;

Route::middleware(['web'])
    ->prefix('{$routeUri}')
    ->name('{$routeName}.')
    ->group(function () {
        Route::get('/', [{$name}Controller::class, 'index'])->name('index');
    });
PHP
            );
            File::put("{$modulePath}/Routes/api.php", "<?php\n\n// API routes not used in Web mode\n");
        }
        
        if ($moduleType === 'web') {
            if ($useInertia && class_exists(\App\Traits\HasInertiaModule::class)) {
                \App\Traits\HasInertiaModule::generateInertiaStructure($name);
                $this->info("Inertia pages generated.");
            } else {
                File::put(
                    "{$modulePath}/resources/views/index.blade.php",
                    "<h1>{$name} Web Module Loaded Successfully</h1>"
                );
            }
        }

        $this->info("Module '{$name}' has been successfully created.");

        return Command::SUCCESS;
    }
}
