<?php

namespace App\Modules\Report\Jobs;

use App\Modules\Report\Models\ReportExport;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class GenerateReportJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(
        protected $tenantId,
        protected $userId,
        protected $type,
        protected $format,
        protected $dateFrom,
        protected $dateTo
    ) {}

    public function handle(): void
    {
        Log::info("Generating report for tenant {$this->tenantId}, user {$this->userId}");

        // Simulation of file generation logic
        $fileName = "report_{$this->type}_" . time() . ".{$this->format}";
        $filePath = "reports/{$this->tenantId}/{$fileName}";
        $content = "Simulated binary data of {$this->format} for {$this->type} from {$this->dateFrom} to {$this->dateTo}";

        Storage::put($filePath, $content);

        // Record in DB for cleanup
        ReportExport::create([
            'tenant_id' => $this->tenantId,
            'file_name' => $fileName,
            'file_path' => $filePath,
            'file_type' => $this->format,
            'expires_at' => now()->addMinutes(30),
        ]);

        // [SIMULATION] Send Email with Download Link
        $downloadUrl = "https://kasirjagat.test/download/{$fileName}";
        Log::info("Email sent to user {$this->userId} with link: {$downloadUrl}");
    }
}
