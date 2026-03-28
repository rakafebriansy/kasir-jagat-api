<?php

namespace App\Console\Commands;

use App\Traits\HasInertiaModule;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use InvalidArgumentException;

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

        File::makeDirectory("{$modulePath}/Http/Controllers", 0755, true);
        File::makeDirectory("{$modulePath}/Models", 0755, true);
        File::makeDirectory("{$modulePath}/database/migrations", 0755, true);
        File::makeDirectory("{$modulePath}/Providers", 0755, true);
        File::makeDirectory("{$modulePath}/resources/views", 0755, true);
        File::makeDirectory("{$modulePath}/Routes", 0755, true);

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

        if (! str_contains($content, $providerClass)) {
            $content = str_replace("];", "    {$providerClass}\n];", $content);
            File::put($providersFile, $content);
        }

        $useInertia = $this->confirm(
            "Generate Inertia Pages for module {$name}?",
            true
        );

        if ($useInertia) {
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

        File::put(
            "{$modulePath}/Http/Controllers/{$name}Controller.php",
            $controllerTemplate
        );

        $routeUri  = Str::kebab($name);
        $routeName = Str::snake($name);

        File::put(
            "{$modulePath}/Routes/web.php",
            <<<PHP
<?php

use Illuminate\Support\Facades\Route;
use App\\Modules\\{$name}\\Http\\Controllers\\{$name}Controller;

Route::prefix('{$routeUri}')
    ->name('{$routeName}.')
    ->group(function () {
        Route::get('/', [{$name}Controller::class, 'index'])
            ->name('index');
    });
PHP
        );

        File::put(
            "{$modulePath}/Routes/api.php",
            "<?php\n\nuse Illuminate\Support\Facades\Route;\n\n// API routes for {$name}\n"
        );

        if ($useInertia) {
            HasInertiaModule::generateInertiaStructure($name);
            $this->info("Inertia pages generated.");
        } else {
            File::put(
                "{$modulePath}/Resources/views/index.blade.php",
                "<h1>{$name} Module Loaded Successfully</h1>"
            );
        }

        $this->info("Module '{$name}' has been successfully created.");

        return Command::SUCCESS;
    }
}
