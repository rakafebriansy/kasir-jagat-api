<?php

namespace App\Modules\Report\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Sales\Models\SalesOrder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use OpenApi\Annotations as OA;

class InvoiceController extends Controller
{
    /**
     * @OA\Get(
     *     path="/api/report/invoices/{id}/print-data",
     *     summary="Get structured JSON for thermal printing",
     *     description="Returns a lightweight JSON for Flutter clients to print receipts directly.",
     *     tags={"Report - Invoicing"},
     *     security={{"bearerAuth": {}}},
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="string", format="uuid")),
     *     @OA\Response(response="200", description="Successful")
     * )
     */
    public function getPrintData($id)
    {
        $tenantId = auth()->user()->tenant_id;

        $order = SalesOrder::with(['lines', 'customer', 'user', 'outlet', 'payments'])
            ->where('id', $id)
            ->where('tenant_id', $tenantId)
            ->first();

        if (!$order) {
            return response()->json(['message' => 'Invoice tidak ditemukan.'], 404);
        }

        return response()->json([
            'message' => 'Data cetak struk berhasil dimuat.',
            'data' => $order
        ]);
    }
}
