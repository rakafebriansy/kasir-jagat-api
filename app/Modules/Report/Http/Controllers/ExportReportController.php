<?php

namespace App\Modules\Report\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Report\Jobs\GenerateReportJob;
use Illuminate\Http\Request;
use OpenApi\Annotations as OA;

class ExportReportController extends Controller
{
    /**
     * @OA\Post(
     *     path="/api/report/exports/request",
     *     summary="Request a new financial report export",
     *     description="Dispatches an async job to generate PDF/Excel and sends link to email. File expires in 30 minutes.",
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
     *     @OA\Response(response="202", description="Request Accepted")
     * )
     */
    public function requestExport(Request $request)
    {
        $user = auth()->user();
        
        $validated = $request->validate([
            'type' => 'required|string|in:sales_summary,inventory_aging,profit_loss',
            'format' => 'required|string|in:pdf,excel',
            'date_from' => 'nullable|date',
            'date_to' => 'nullable|date'
        ]);

        // Dispatch async job
        GenerateReportJob::dispatch(
            $user->tenant_id,
            $user->id,
            $validated['type'],
            $validated['format'],
            $validated['date_from'] ?? now()->startOfMonth()->toDateString(),
            $validated['date_to'] ?? now()->endOfMonth()->toDateString()
        );

        return response()->json([
            'message' => 'Permintaan laporan sedang diproses. Tautan unduhan akan dikirim ke email Anda dalam beberapa saat.',
        ], 202);
    }
}
