<?php

namespace App\Console\Commands;

use App\Traits\HasInertiaModule;
use Illuminate\Console\Command;

class GenerateModule extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:generate-module {module_name}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Generate a new module structure';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $moduleName = $this->argument('module_name');
        HasInertiaModule::generateInertiaStructure($moduleName);
        //
    }
}
