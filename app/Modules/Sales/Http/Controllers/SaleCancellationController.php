<?php

namespace App\Modules\Sales\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Inventory\Models\Stock;
use App\Modules\Inventory\Models\StockHistory;
use App\Modules\Sales\Models\SaleCancellation;
use App\Modules\Sales\Models\SalesOrder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use OpenApi\Annotations as OA;

class SaleCancellationController extends Controller
{
    /**
     * @OA\Post(
     *     path="/api/sales/orders/{id}/request-cancel-otp",
     *     summary="Request OTP for cancellation via Owner's email",
     *     tags={"Sales - Cancellation"},
     *     security={{"bearerAuth": {}}},
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="string", format="uuid")),
     *     @OA\Response(response="200", description="OTP Sent")
     * )
     */
    public function requestOtp(Request $request, $id)
    {
        $user = auth()->user();
        $tenantId = $user->tenant_id;
        $order = SalesOrder::where('tenant_id', $tenantId)->findOrFail($id);

        if ($order->order_status === 'cancelled') {
            return response()->json(['message' => 'Pesanan sudah dibatalkan sebelumnya.'], 400);
        }

        $owner = User::where('tenant_id', $tenantId)->where('role', 'tenant')->first();
        if (!$owner) {
            return response()->json(['message' => 'Data pemilik tidak ditemukan.'], 404);
        }

        $otp = str_pad(rand(0, 999999), 6, '0', STR_PAD_LEFT);
        $cacheKey = 'cancel_otp_' . $order->id;
        Cache::put($cacheKey, $otp, now()->addMinutes(15));

        try {
            Mail::raw(
                "Halo {$owner->name},\n\nKaryawan {$user->name} meminta persetujuan untuk membatalkan pesanan #{$order->order_number}.\n\nKode OTP Anda adalah: {$otp}\n\nKode ini berlaku selama 15 menit.", 
                function ($message) use ($owner) {
                    $message->to($owner->email)
                            ->subject('OTP Pembatalan Pesanan - Kasir Jagat');
                }
            );
        } catch (\Exception $e) {
            Log::error('Failed to send OTP email: ' . $e->getMessage());
            return response()->json(['message' => 'Gagal mengirim email OTP ke pemilik.'], 500);
        }

        return response()->json([
            'message' => 'Kode OTP telah dikirim ke email pemilik. Silakan minta kode tersebut untuk melanjutkan pembatalan.'
        ]);
    }

    /**
     * @OA\Post(
     *     path="/api/sales/orders/{id}/cancel",
     *     summary="Cancel a sales order directly (requires OTP for employee)",
     *     tags={"Sales - Cancellation"},
     *     security={{"bearerAuth": {}}},
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="string", format="uuid")),
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"reason"},
     *             @OA\Property(property="reason", type="string", example="Salah input item"),
     *             @OA\Property(property="otp", type="string", example="123456")
     *         )
     *     ),
     *     @OA\Response(response="201", description="Cancelled")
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
            'reason' => 'required|string|max:500',
            'otp' => 'nullable|string|size:6'
        ]);

        try {
            DB::beginTransaction();

            if ($user->role === 'tenant') {
                // Owner cancels directly
                $this->processCancellation($order, $user->id, $validated['reason']);

                // Create record for audit trail
                SaleCancellation::create([
                    'tenant_id' => $tenantId,
                    'sales_order_id' => $order->id,
                    'requested_by' => $user->id,
                    'approved_by' => $user->id,
                    'reason' => $validated['reason'],
                    'status' => 'approved'
                ]);

                $message = 'Pesanan berhasil dibatalkan dan stok dikembalikan.';
            } else {
                // Employee
                if (empty($validated['otp'])) {
                    // Mode Asynchronous (Tanpa OTP) -> Pending
                    // 1. Ubah status order
                    $order->update(['order_status' => 'cancellation_requested']);
                    
                    // 2. Buat record cancellation 'pending'
                    SaleCancellation::create([
                        'tenant_id' => $tenantId,
                        'sales_order_id' => $order->id,
                        'requested_by' => $user->id,
                        'reason' => $validated['reason'],
                        'status' => 'pending'
                    ]);

                    $message = 'Permohonan pembatalan berhasil dikirim. Menunggu persetujuan pemilik.';
                } else {
                    // Mode Synchronous (Dengan OTP valid) -> Langsung Batal
                    $cacheKey = 'cancel_otp_' . $order->id;
                    $storedOtp = Cache::get($cacheKey);

                    if (!$storedOtp || $storedOtp !== $validated['otp']) {
                        return response()->json(['message' => 'Kode OTP tidak valid atau sudah kedaluwarsa.'], 400);
                    }

                    // Process cancellation
                    $this->processCancellation($order, $user->id, $validated['reason']);
                    
                    SaleCancellation::create([
                        'tenant_id' => $tenantId,
                        'sales_order_id' => $order->id,
                        'requested_by' => $user->id,
                        'approved_by' => $user->id,
                        'reason' => $validated['reason'],
                        'status' => 'approved'
                    ]);

                    Cache::forget($cacheKey);
                    $message = 'Pesanan berhasil dibatalkan menggunakan OTP dan stok dikembalikan.';
                }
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
            ->where('sales_order_id', $id)
            ->where('status', 'pending')
            ->firstOrFail();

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

    public function rejectCancellation(Request $request, $id)
    {
        $user = auth()->user();
        if ($user->role !== 'tenant') {
            return response()->json(['message' => 'Hanya pemilik (tenant) yang dapat menolak pembatalan.'], 403);
        }

        $cancellation = SaleCancellation::where('tenant_id', $user->tenant_id)
            ->where('sales_order_id', $id)
            ->where('status', 'pending')
            ->firstOrFail();

        try {
            DB::beginTransaction();
            
            // Revert order status back to confirmed
            $cancellation->order->update(['order_status' => 'confirmed']);
            
            $cancellation->update([
                'status' => 'rejected',
                'approved_by' => $user->id
            ]);

            DB::commit();
            return response()->json(['message' => 'Permintaan pembatalan ditolak. Status pesanan kembali dikonfirmasi.']);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Cancellation Rejection Error: ' . $e->getMessage(), ['exception' => $e]);
            return response()->json(['message' => 'Gagal menolak pembatalan: ' . $e->getMessage()], 500);
        }
    }

    /**
     * Logic to revert stocks and update order status
     */
    private function processCancellation(SalesOrder $order, $userId, $reason)
    {
        $order->update([
            'order_status' => 'cancelled',
            'payment_status' => 'unpaid'
        ]);

        // 1. Delete associated payments to rollback revenue
        \App\Modules\Sales\Models\Payment::where('sales_order_id', $order->id)->delete();

        // 2. Delete associated receivables if any
        \App\Modules\Report\Models\AccountReceivable::where('source_type', 'sales_order')
            ->where('source_id', $order->id)
            ->delete();

        // 3. Revert Outbounds
        $outbounds = \App\Modules\Inventory\Models\StockOutbound::where('tenant_id', $order->tenant_id)
            ->where('reference_number', $order->order_number)
            ->get();
        foreach ($outbounds as $outbound) {
            \App\Modules\Inventory\Models\StockOutboundLine::where('stock_outbound_id', $outbound->id)->delete();
            $outbound->delete();
        }

        // 4. Revert stocks with tenant isolation and locking
        foreach ($order->lines as $line) {
            $defaultVariant = \App\Modules\MasterData\Models\ItemVariant::where('item_id', $line->item_id)
                ->where('name', 'Default')
                ->first();
            $effectiveVariantId = $defaultVariant ? $defaultVariant->id : $line->item_variant_id;

            $stock = Stock::where([
                'tenant_id' => $order->tenant_id,
                'outlet_id' => $order->outlet_id,
                'item_id' => $line->item_id,
                'item_variant_id' => $effectiveVariantId
            ])->lockForUpdate()->first();

            if ($stock) {
                $stock->increment('quantity', $line->quantity);
            }

            // Record history revert
            StockHistory::create([
                'tenant_id' => $order->tenant_id,
                'outlet_id' => $order->outlet_id,
                'item_id' => $line->item_id,
                'item_variant_id' => $effectiveVariantId,
                'quantity_change' => $line->quantity,
                'reference_type' => 'sale_cancellation',
                'reference_id' => $order->id,
                'date' => now()
            ]);
        }
    }
}
