<?php

namespace App\Modules\Sales\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Inventory\Models\Stock;
use App\Modules\Inventory\Models\StockHistory;
use App\Modules\Sales\Models\SaleCancellation;
use App\Modules\Sales\Models\SalesOrder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use OpenApi\Annotations as OA;

class SaleCancellationController extends Controller
{
    /**
     * @OA\Post(
     *     path="/api/sales/orders/{id}/cancel",
     *     summary="Cancel or request cancellation for a sales order",
     *     tags={"Sales - Cancellation"},
     *     security={{"bearerAuth": {}}},
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="string", format="uuid")),
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"reason"},
     *             @OA\Property(property="reason", type="string", example="Salah input item")
     *         )
     *     ),
     *     @OA\Response(response="201", description="Requested or Cancelled")
     * )
     */
    public function requestCancellation(Request $request, $id)
    {
        $user = auth()->user();
        $tenantId = $user->tenant_id;
        $order = SalesOrder::where('tenant_id', $tenantId)->findOrFail($id);

        if ($order->order_status === 'cancelled') {
            return response()->json(['message' => 'Pesanan sudah dibatalkan sebelumnya.'], 400);
        }

        $validated = $request->validate([
            'reason' => 'required|string|max:500'
        ]);

        try {
            DB::beginTransaction();

            if ($user->role === 'tenant') {
                // Owner cancels directly
                $this->processCancellation($order, $user->id, $validated['reason']);
                $message = 'Pesanan berhasil dibatalkan dan stok dikembalikan.';
            } else {
                // Employee requests cancellation
                $order->update(['order_status' => 'cancellation_requested']);
                SaleCancellation::create([
                    'tenant_id' => $tenantId,
                    'sales_order_id' => $order->id,
                    'requested_by' => $user->id,
                    'reason' => $validated['reason'],
                    'status' => 'pending'
                ]);
                $message = 'Permintaan pembatalan telah diajukan ke pemilik.';
            }

            DB::commit();
            return response()->json(['message' => $message]);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Cancellation Request Error: ' . $e->getMessage(), ['exception' => $e]);
            return response()->json(['message' => 'Gagal memproses pembatalan: ' . $e->getMessage()], 500);
        }
    }

    /**
     * @OA\Post(
     *     path="/api/sales/cancellations/{id}/approve",
     *     summary="Approve a cancellation request (Owner only)",
     *     tags={"Sales - Cancellation"},
     *     security={{"bearerAuth": {}}},
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="string", format="uuid")),
     *     @OA\Response(response="200", description="Approved")
     * )
     */
    public function approveCancellation(Request $request, $id)
    {
        $user = auth()->user();
        if ($user->role !== 'tenant') {
            return response()->json(['message' => 'Hanya pemilik (tenant) yang dapat menyetujui pembatalan.'], 403);
        }

        $cancellation = SaleCancellation::where('tenant_id', $user->tenant_id)
            ->where('status', 'pending')
            ->findOrFail($id);

        try {
            DB::beginTransaction();
            
            $this->processCancellation($cancellation->order, $user->id, $cancellation->reason);
            $cancellation->update([
                'status' => 'approved',
                'approved_by' => $user->id
            ]);

            DB::commit();
            return response()->json(['message' => 'Pembatalan disetujui. Stok telah dikembalikan.']);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Cancellation Approval Error: ' . $e->getMessage(), ['exception' => $e]);
            return response()->json(['message' => 'Gagal menyetujui pembatalan: ' . $e->getMessage()], 500);
        }
    }

    /**
     * Logic to revert stocks and update order status
     */
    private function processCancellation(SalesOrder $order, $userId, $reason)
    {
        $order->update(['order_status' => 'cancelled']);

        // Revert stocks
        foreach ($order->lines as $line) {
            $stock = Stock::where([
                'outlet_id' => $order->outlet_id,
                'item_id' => $line->item_id,
                'item_variant_id' => $line->item_variant_id
            ])->first();

            if ($stock) {
                $stock->quantity += $line->quantity;
                $stock->save();
            }

            // Record history revert
            StockHistory::create([
                'tenant_id' => $order->tenant_id,
                'outlet_id' => $order->outlet_id,
                'item_id' => $line->item_id,
                'item_variant_id' => $line->item_variant_id,
                'quantity_change' => $line->quantity,
                'reference_type' => 'sale_cancellation',
                'reference_id' => $order->id,
                'date' => now()
            ]);
        }
    }
}
