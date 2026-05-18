<?php

namespace App\Modules\Report\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Report\Models\ReportExport;
use App\Modules\Sales\Models\SalesOrder;
use App\Modules\Inventory\Models\Stock;
use App\Modules\Report\Exports\SalesSummaryExport;
use App\Modules\Report\Exports\InventorySummaryExport;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Barryvdh\DomPDF\Facade\Pdf;
use Maatwebsite\Excel\Facades\Excel;
use OpenApi\Annotations as OA;

class ExportReportController extends Controller
{
    /**
     * @OA\Post(
     *     path="/api/report/exports/request",
     *     summary="Request a new financial report export",
     *     description="Generates PDF/Excel synchronously and returns a download URL. File expires in 30 minutes.",
     *     tags={"Report - Exports"},
     *     security={{"bearerAuth": {}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"type", "format"},
     *             @OA\Property(property="type", type="string", example="sales_summary"),
     *             @OA\Property(property="format", type="string", example="pdf"),
     *             @OA\Property(property="date_from", type="string", format="date"),
     *             @OA\Property(property="date_to", type="string", format="date")
     *         )
     *     ),
     *     @OA\Response(
     *         response="200",
     *         description="Report generated successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="message", type="string"),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="file_url", type="string"),
     *                 @OA\Property(property="file_name", type="string")
     *             )
     *         )
     *     )
     * )
     */
    public function requestExport(Request $request)
    {
        $user = auth()->user();
        
        $validated = $request->validate([
            'type' => 'required|string|in:sales_summary,inventory_summary',
            'format' => 'required|string|in:pdf,excel',
            'date_from' => 'nullable|date',
            'date_to' => 'nullable|date',
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date',
            'outlet_id' => 'nullable|string'
        ]);

        $dateFrom = $validated['start_date'] ?? $validated['date_from'] ?? now()->startOfMonth()->toDateString();
        $dateTo = $validated['end_date'] ?? $validated['date_to'] ?? now()->endOfMonth()->toDateString();

        $outletId = $validated['outlet_id'] ?? null;
        // 1. Fetch Data Query Builder
        $query = $this->getReportData($validated['type'], $user->tenant_id, $dateFrom, $dateTo, $outletId);

        if (!$query->exists()) {
            return response()->json([
                'message' => 'Tidak ada data untuk diekspor pada rentang tanggal tersebut.',
            ], 404);
        }

        // 2. Generate File
        $fileName = "report_{$validated['type']}_" . time() . "." . ($validated['format'] === 'pdf' ? 'pdf' : 'xlsx');
        $folderPath = "reports/{$user->tenant_id}";
        $filePath = "{$folderPath}/{$fileName}";

        // Hotfix: Increase memory and time limits for massive report generations
        ini_set('memory_limit', '1024M');
        ini_set('max_execution_time', '300');

        if ($validated['format'] === 'pdf') {
            if ($query->count() > 1000) {
                return response()->json([
                    'message' => 'Data terlalu besar untuk diekspor ke PDF (Maksimal 1000 baris). Silakan gunakan format Excel.',
                ], 422);
            }
            $pdf = Pdf::loadView("reports.{$validated['type']}", [
                'data' => $query->get(),
                'date_from' => $dateFrom,
                'date_to' => $dateTo
            ]);
            Storage::put($filePath, $pdf->output());
        } else {
            $export = match($validated['type']) {
                'sales_summary' => new SalesSummaryExport($query),
                'inventory_summary' => new InventorySummaryExport($query),
                default => new SalesSummaryExport($query),
            };
            Excel::store($export, $filePath);
        }

        // 3. Record in DB
        ReportExport::create([
            'tenant_id' => $user->tenant_id,
            'file_name' => $fileName,
            'file_path' => $filePath,
            'file_type' => $validated['format'],
            'expires_at' => now()->addMinutes(30),
        ]);

        return response()->json([
            'message' => 'Laporan berhasil dibuat.',
            'data' => [
                'file_url' => url('/api/report/download/' . $fileName),
                'file_name' => $fileName
            ]
        ]);
    }

    /**
     * @OA\Get(
     *     path="/api/report/download/{filename}",
     *     summary="Download a generated report file",
     *     description="Downloads the requested report file if it exists and belongs to the user's tenant.",
     *     tags={"Report - Exports"},
     *     security={{"bearerAuth": {}}},
     *     @OA\Parameter(
     *         name="filename",
     *         in="path",
     *         required=true,
     *         @OA\Schema(type="string")
     *     ),
     *     @OA\Response(response="200", description="File download"),
     *     @OA\Response(response="404", description="File not found")
     * )
     */
    public function download($filename)
    {
        $user = auth()->user();
        $filePath = "reports/{$user->tenant_id}/{$filename}";

        if (!Storage::exists($filePath)) {
            abort(404, 'File tidak ditemukan atau sudah kadaluarsa.');
        }

        return Storage::download($filePath);
    }

    protected function getReportData($type, $tenantId, $dateFrom, $dateTo, $outletId = null)
    {
        if ($type === 'sales_summary') {
            $query = SalesOrder::with('customer')
                ->where('tenant_id', $tenantId)
                ->where('order_status', '!=', 'cancelled')
                ->whereDate('created_at', '>=', $dateFrom)
                ->whereDate('created_at', '<=', $dateTo);

            if ($outletId && $outletId !== 'null' && $outletId !== 'undefined') {
                $query->where('outlet_id', $outletId);
            }

            return $query->orderBy('created_at', 'desc');
        }

        if ($type === 'inventory_summary') {
            $query = Stock::with(['item', 'variant', 'outlet'])
                ->where('tenant_id', $tenantId);

            if ($outletId && $outletId !== 'null' && $outletId !== 'undefined') {
                $query->where('outlet_id', $outletId);
            }

            return $query;
        }

        // Add other report types here
        return SalesOrder::whereRaw('1 = 0');
    }

}
