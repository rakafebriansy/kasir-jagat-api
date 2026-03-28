<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Symfony\Component\Process\Process;

class SetupInertiaCommand extends Command
{
    protected $signature = 'module:setup-inertia';

    protected $description = 'Setup Inertia.js and it\'s middleware';

    public function handle()
    {
        $this->info('Starting Inertia installation...');

        $this->runShellCommand(['composer', 'require', 'inertiajs/inertia-laravel']);

        if (!File::isDirectory(app_path('Http/Middleware'))) {
            File::makeDirectory(app_path('Http/Middleware'), 0755, true);
        }

        $stub = <<<'PHP'
<?php

namespace App\Http\Middleware;

use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     */
    public function share(Request $request): array
    {
        return array_merge(parent::share($request), [
            'auth' => [
                'user' => $request->user() ? array_merge($request->user()->toArray(), [
                    'roles' => $request->user()->getRoleNames(),
                    'permissions' => $request->user()->getAllPermissions()->pluck('name')->toArray(),
                ]) : null,
            ],
        ]);
    }
}
PHP;

        $filePath = app_path('Http/Middleware/HandleInertiaRequests.php');
        File::put($filePath, $stub);
        
        $this->info("Created: $filePath");

        $this->registerMiddleware();

        $this->info('Inertia setup completed successfully.');
    }

    protected function registerMiddleware()
    {
        $bootstrapAppPath = base_path('bootstrap/app.php');

        if (!File::exists($bootstrapAppPath)) {
            $this->warn("File bootstrap/app.php is not found. Please register the middleware manually.");
            return;
        }

        $content = File::get($bootstrapAppPath);

        if (str_contains($content, 'HandleInertiaRequests::class')) {
            $this->info('Middleware HandleInertiaRequests is already registered at bootstrap/app.php.');
            return;
        }

        $middlewareSnippet = <<<PHP
\$middleware->web(append: [
            \App\Http\Middleware\HandleInertiaRequests::class,
        ]);
PHP;

        $search = '->withMiddleware(function (Middleware $middleware) {';

        if (str_contains($content, $search)) {
            $replace = $search . "\n        " . $middlewareSnippet;
            $content = str_replace($search, $replace, $content);
            
            File::put($bootstrapAppPath, $content);
            $this->info("HandleInertiaRequests middleware registered to bootstrap/app.php.");
        } else {
            $this->warn("withMiddleware block not found in bootstrap/app.php. Please add manually.");
        }
    }

    protected function runShellCommand(array $command)
    {
        $process = new Process($command);
        $process->setTimeout(null);
        $process->run(function ($type, $buffer) {
            $this->output->write($buffer);
        });
    }
}