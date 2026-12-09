<?php

namespace App\Modules\Backup\Services;

class BackupProcessLauncher
{
    public function isAvailable(): bool
    {
        return function_exists($this->isWindows() ? 'popen' : 'exec');
    }

    public function launch(): void
    {
        $command = 'php "'.base_path('artisan').'" backup:run';

        if ($this->isWindows()) {
            pclose(popen('start /B '.$command.' > NUL', 'r'));

            return;
        }

        exec($command.' > /dev/null 2>&1 &');
    }

    private function isWindows(): bool
    {
        return strtoupper(substr(PHP_OS, 0, 3)) === 'WIN';
    }
}
