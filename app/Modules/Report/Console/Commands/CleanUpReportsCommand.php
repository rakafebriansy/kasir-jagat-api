<?php

namespace App\Modules\Report\Console\Commands;

use App\Modules\Report\Models\ReportExport;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class CleanUpReportsCommand extends Command
{
    protected $signature = 'report:cleanup';
    protected $description = 'Clean up temporary report files older than 30 minutes.';

    public function handle(): void
    {
        $expired = ReportExport::where('expires_at', '<', now())->get();

        foreach ($expired as $export) {
            if (Storage::exists($export->file_path)) {
                Storage::delete($export->file_path);
            }
            $export->delete();
            Log::info("Deleted expired report: {$export->file_name}");
        }

        $this->info("Cleaned up " . $expired->count() . " report(s).");
    }
}
