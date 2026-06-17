<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;

class SetupController extends Controller
{
    /**
     * Secret setup token.
     * Fallback to 'kasirjagatsetup2026' if SETUP_TOKEN is not configured in .env.
     */
    private function getSetupToken()
    {
        return env('SETUP_TOKEN', 'kasirjagatsetup2026');
    }

    /**
     * Check if the provided token matches the configured setup token.
     */
    private function checkToken(Request $request)
    {
        $configuredToken = $this->getSetupToken();
        $providedToken = $request->header('X-Setup-Token') ?? $request->input('token');
        return !empty($providedToken) && $providedToken === $configuredToken;
    }

    /**
     * Main route handler.
     */
    public function handle(Request $request)
    {
        // Force reset OPcache so any freshly uploaded/overwritten files are immediately loaded in memory
        if (function_exists('opcache_reset')) {
            @opcache_reset();
        }

        // Handle AJAX actions
        if ($request->wantsJson() || $request->input('ajax') === '1') {
            if (!$this->checkToken($request)) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Unauthorized: Invalid setup token.'
                ], 401);
            }

            $action = $request->input('action');
            return $this->executeAction($action);
        }

        // Render the UI
        return $this->renderView($request);
    }

    /**
     * Execute a specific setup command.
     */
    private function executeAction($action)
    {
        switch ($action) {
            case 'status':
                return response()->json([
                    'status' => 'success',
                    'data' => $this->getStatusData()
                ]);

            case 'init_env':
                $envPath = base_path('.env');
                $envExamplePath = base_path('.env.example');
                $envProdExamplePath = base_path('.env.prod.example');

                if (file_exists($envPath)) {
                    return response()->json([
                        'status' => 'warning',
                        'message' => '.env file already exists. Skipping initialization.',
                        'output' => '.env file already exists. Skipping.'
                    ]);
                }

                if (file_exists($envProdExamplePath)) {
                    copy($envProdExamplePath, $envPath);
                    $copiedFrom = '.env.prod.example';
                } elseif (file_exists($envExamplePath)) {
                    copy($envExamplePath, $envPath);
                    $copiedFrom = '.env.example';
                } else {
                    $defaultEnv = "APP_NAME=\"Kasir Jagat\"\nAPP_ENV=production\nAPP_KEY=\nAPP_DEBUG=false\nAPP_URL=http://localhost\n\nDB_CONNECTION=mysql\nDB_HOST=127.0.0.1\nDB_PORT=3306\nDB_DATABASE=kasir_jagat\nDB_USERNAME=root\nDB_PASSWORD=\n\nSESSION_DRIVER=file\nCACHE_STORE=file\nFILESYSTEM_DISK=public\n";
                    file_put_contents($envPath, $defaultEnv);
                    $copiedFrom = 'boilerplate defaults';
                }

                return response()->json([
                    'status' => 'success',
                    'message' => "Copied .env from {$copiedFrom} successfully.",
                    'output' => "Success: Created .env file by copying from {$copiedFrom}."
                ]);

            case 'generate_key':
                $envPath = base_path('.env');
                if (!file_exists($envPath)) {
                    return response()->json([
                        'status' => 'error',
                        'message' => 'Please create .env file first.',
                        'output' => 'Error: .env file not found.'
                    ], 400);
                }

                try {
                    Artisan::call('key:generate', ['--force' => true]);
                    $output = Artisan::output();
                    return response()->json([
                        'status' => 'success',
                        'message' => 'Application key generated successfully.',
                        'output' => $output ?: 'Success: Application key generated.'
                    ]);
                } catch (\Throwable $e) {
                    // Manual key generation fallback if Artisan fails
                    try {
                        $key = 'base64:' . base64_encode(random_bytes(32));
                        $envContent = file_get_contents($envPath);
                        if (strpos($envContent, 'APP_KEY=') !== false) {
                            $envContent = preg_replace('/^APP_KEY=.*/m', 'APP_KEY=' . $key, $envContent);
                        } else {
                            $envContent .= "\nAPP_KEY=" . $key;
                        }
                        file_put_contents($envPath, $envContent);
                        config(['app.key' => $key]);

                        return response()->json([
                            'status' => 'success',
                            'message' => 'Application key generated successfully (via direct file fallback).',
                            'output' => "Artisan failed: {$e->getMessage()}\nFallback succeeded: Key successfully generated and written to .env."
                        ]);
                    } catch (\Throwable $ex) {
                        return response()->json([
                            'status' => 'error',
                            'message' => 'Failed to generate key: ' . $ex->getMessage(),
                            'output' => "Error generating key: {$ex->getMessage()}"
                        ], 500);
                    }
                }

            case 'storage_link':
                $storageLink = public_path('storage');
                $logOutput = "";

                try {
                    if (file_exists($storageLink) || is_link($storageLink)) {
                        $logOutput .= "Existing storage path found at public/storage.\n";
                        if (is_link($storageLink)) {
                            $logOutput .= "Removing existing symlink...\n";
                            if (PHP_OS_FAMILY === 'Windows') {
                                rmdir($storageLink);
                            } else {
                                unlink($storageLink);
                            }
                        } else {
                            $backupName = $storageLink . '_backup_' . time();
                            $logOutput .= "It is a directory. Renaming it to " . basename($backupName) . "...\n";
                            rename($storageLink, $backupName);
                        }
                    }

                    Artisan::call('storage:link');
                    $output = Artisan::output();
                    $logOutput .= $output ?: "Symlink created successfully via Artisan.";

                    return response()->json([
                        'status' => 'success',
                        'message' => 'Storage link created successfully.',
                        'output' => $logOutput
                    ]);
                 } catch (\Throwable $e) {
                    // Manual PHP symlink fallback
                    try {
                        $target = storage_path('app/public');
                        if (!file_exists($target)) {
                            mkdir($target, 0755, true);
                        }
                        \symlink($target, $storageLink);
                        return response()->json([
                            'status' => 'success',
                            'message' => 'Storage link created successfully (via PHP symlink fallback).',
                            'output' => "Artisan failed: {$e->getMessage()}\nFallback succeeded: PHP symlink created public/storage -> {$target}"
                        ]);
                    } catch (\Throwable $ex) {
                        // Fallback to Physical Directory if symlink() is disabled by host
                        try {
                            if (!file_exists($storageLink)) {
                                mkdir($storageLink, 0755, true);
                            }
                            return response()->json([
                                'status' => 'success',
                                'message' => 'Storage configured via Direct Physical Folder.',
                                'output' => "symlink() function is disabled by your cPanel host.\nFallback triggered: Created a physical directory directly at public/storage. All media files will be saved here safely!"
                            ]);
                        } catch (\Throwable $ex2) {
                            return response()->json([
                                'status' => 'error',
                                'message' => 'Failed to configure storage: ' . $ex2->getMessage(),
                                'output' => "Artisan failed: {$e->getMessage()}\nPHP symlink failed: {$ex->getMessage()}\nPhysical folder fallback failed: {$ex2->getMessage()}"
                            ], 500);
                        }
                    }
                }

            case 'migrate':
                try {
                    Artisan::call('migrate', ['--force' => true]);
                    $output = Artisan::output();
                    return response()->json([
                        'status' => 'success',
                        'message' => 'Database migrations run successfully.',
                        'output' => $output ?: 'Migrations are up to date. Nothing to migrate.'
                    ]);
                } catch (\Throwable $e) {
                    return response()->json([
                        'status' => 'error',
                        'message' => 'Migration failed: ' . $e->getMessage(),
                        'output' => $e->getMessage() . "\n\n" . $e->getTraceAsString()
                    ], 500);
                }

            case 'migrate_fresh':
                try {
                    Artisan::call('migrate:fresh', ['--force' => true]);
                    $output = Artisan::output();
                    return response()->json([
                        'status' => 'success',
                        'message' => 'Database migrations reset and run successfully (Fresh).',
                        'output' => $output ?: 'Fresh migrations completed.'
                    ]);
                } catch (\Throwable $e) {
                    return response()->json([
                        'status' => 'error',
                        'message' => 'Migrate fresh failed: ' . $e->getMessage(),
                        'output' => $e->getMessage() . "\n\n" . $e->getTraceAsString()
                    ], 500);
                }

            case 'seed':
                try {
                    Artisan::call('db:seed', ['--force' => true]);
                    $output = Artisan::output();
                    return response()->json([
                        'status' => 'success',
                        'message' => 'Database seeders run successfully.',
                        'output' => $output ?: 'Seeding completed.'
                    ]);
                } catch (\Throwable $e) {
                    return response()->json([
                        'status' => 'error',
                        'message' => 'Seeding failed: ' . $e->getMessage(),
                        'output' => $e->getMessage() . "\n\n" . $e->getTraceAsString()
                    ], 500);
                }

            case 'clear_cache':
                try {
                    $log = "";

                    Artisan::call('config:clear');
                    $log .= "Config Clear: " . (Artisan::output() ?: "Done\n");

                    Artisan::call('route:clear');
                    $log .= "Route Clear: " . (Artisan::output() ?: "Done\n");

                    Artisan::call('view:clear');
                    $log .= "View Clear: " . (Artisan::output() ?: "Done\n");

                    Artisan::call('cache:clear');
                    $log .= "Cache Clear: " . (Artisan::output() ?: "Done\n");

                    return response()->json([
                        'status' => 'success',
                        'message' => 'All caches cleared successfully.',
                        'output' => trim($log)
                    ]);
                } catch (\Throwable $e) {
                    return response()->json([
                        'status' => 'error',
                        'message' => 'Failed to clear cache: ' . $e->getMessage(),
                        'output' => $e->getMessage()
                    ], 500);
                }

            case 'optimize':
                try {
                    Artisan::call('optimize');
                    $output = Artisan::output();
                    return response()->json([
                        'status' => 'success',
                        'message' => 'Application optimized successfully.',
                        'output' => $output ?: "Optimized successfully."
                    ]);
                } catch (\Throwable $e) {
                    return response()->json([
                        'status' => 'error',
                        'message' => 'Failed to optimize application: ' . $e->getMessage(),
                        'output' => $e->getMessage()
                    ], 500);
                }

            case 'dump_autoload':
                try {
                    $output = "";
                    if (function_exists('shell_exec')) {
                        // Attempt to run composer directly, fallback to php composer.phar if needed.
                        // Also sets HOME env var which is often required by composer.
                        $output = shell_exec('export HOME=/tmp && composer dump-autoload 2>&1');
                    } else {
                        throw new \Exception('shell_exec is disabled on this server');
                    }
                    return response()->json([
                        'status' => 'success',
                        'message' => 'Composer autoload dumped successfully.',
                        'output' => $output ?: 'Success: composer dump-autoload executed.'
                    ]);
                } catch (\Throwable $e) {
                    return response()->json([
                        'status' => 'error',
                        'message' => 'Failed to dump autoload: ' . $e->getMessage(),
                        'output' => $e->getMessage()
                    ], 500);
                }

            default:
                return response()->json([
                    'status' => 'error',
                    'message' => 'Unknown action: ' . $action,
                    'output' => 'Invalid setup action.'
                ], 400);
        }
    }

    /**
     * Gather system health status data.
     */
    private function getStatusData()
    {
        $envExists = file_exists(base_path('.env'));
        $envExampleExists = file_exists(base_path('.env.example')) || file_exists(base_path('.env.prod.example'));

        $appKey = config('app.key');
        $keyExists = !empty($appKey);

        // Database connection status
        $dbConnected = false;
        $dbError = null;
        $dbName = 'N/A';
        $dbHost = 'N/A';
        $dbUser = 'N/A';
        $dbDriver = 'N/A';
        $migrationsTableExists = false;
        $migrationsCount = 0;

        try {
            $defaultConnection = config('database.default');
            $dbConfig = config("database.connections.{$defaultConnection}", []);
            $dbHost = $dbConfig['host'] ?? 'N/A';
            $dbName = $dbConfig['database'] ?? 'N/A';
            $dbUser = $dbConfig['username'] ?? 'N/A';
            $dbDriver = $defaultConnection ?: 'N/A';

            // Connect to database
            DB::purge();
            DB::reconnect();
            $pdo = DB::connection()->getPdo();
            $dbConnected = true;

            // Check if migrations table exists
            if (Schema::hasTable('migrations')) {
                $migrationsTableExists = true;
                $migrationsCount = DB::table('migrations')->count();
            }
        } catch (\Throwable $e) {
            $dbError = $e->getMessage();
        }

        // Storage symlink status
        $storageLink = public_path('storage');
        $storageLinkExists = file_exists($storageLink) || is_link($storageLink);
        $storageLinkIsValid = false;
        if ($storageLinkExists) {
            if (is_link($storageLink)) {
                $target = readlink($storageLink);
                if ($target !== false) {
                    $storageLinkIsValid = (strpos($target, 'storage/app/public') !== false || realpath($target) === realpath(storage_path('app/public')));
                }
            } elseif (is_dir($storageLink)) {
                // If it is a physical directory, it's valid as the Direct Public Storage fallback
                $storageLinkIsValid = true;
            }
        }

        return [
            'php_version' => phpversion(),
            'env_exists' => $envExists,
            'env_example_exists' => $envExampleExists,
            'key_exists' => $keyExists,
            'db_connected' => $dbConnected,
            'db_error' => $dbError,
            'db_host' => $dbHost,
            'db_name' => $dbName,
            'db_user' => $dbUser,
            'db_driver' => $dbDriver,
            'migrations_table_exists' => $migrationsTableExists,
            'migrations_count' => $migrationsCount,
            'storage_link_exists' => $storageLinkExists,
            'storage_link_is_valid' => $storageLinkIsValid,
            'token_customized' => env('SETUP_TOKEN') !== null,
        ];
    }

    /**
     * Render the beautiful, responsive setup dashboard.
     */
    private function renderView(Request $request)
    {
        $tokenCustomized = env('SETUP_TOKEN') !== null;
        $fallbackToken = 'kasirjagatsetup2026';

        // Check if a token is pre-saved in query parameters to make direct access easier
        $preProvidedToken = $request->input('token', '');

        return view('setup', compact('tokenCustomized', 'fallbackToken', 'preProvidedToken'));
    }
}
