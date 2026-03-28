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
        $this->warn("Don't forget to add 'HandleInertiaRequests' middleware to your 'web' middleware group in app/Http/Kernel.php!");
        $this->info('Inertia setup completed successfully.');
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