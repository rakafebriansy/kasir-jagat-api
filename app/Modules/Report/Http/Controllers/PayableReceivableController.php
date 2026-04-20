<?php

namespace App\Modules\Report\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Report\Models\AccountPayable;
use App\Modules\Report\Models\AccountReceivable;
use App\Modules\Report\Models\ReportPayment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use OpenApi\Annotations as OA;

class PayableReceivableController extends Controller
{
    /**
     * @OA\Get(
     *     path="/api/report/receivables",
     *     summary="List all customer credits (Piutang)",
     *     tags={"Report - A/R & A/P"},
     *     security={{"bearerAuth": {}}},
     *     @OA\Response(
     *         response="200", 
     *         description="Successful",
     *         @OA\JsonContent(
     *             @OA\Property(property="data", type="array", @OA\Items(ref="#/components/schemas/AccountReceivable"))
     *         )
     *     )
     * )
     */
    public function indexReceivables(Request $request)
    {
        $tenantId = auth()->user()->tenant_id;
        $status = $request->query('status');

        $query = DB::table('account_receivables')
            ->join('customers', 'account_receivables.customer_id', '=', 'customers.id')
            ->where('account_receivables.tenant_id', $tenantId)
            ->select([
                'account_receivables.*',
                'customers.name as name',
                'account_receivables.amount_due as amount'
            ]);

        if ($status) {
            $query->where('account_receivables.status', $status);
        }

        return response()->json([
            'message' => 'Daftar piutang berhasil diambil.',
            'data' => $query->get()
        ]);
    }

    /**
     * @OA\Get(
     *     path="/api/report/payables",
     *     summary="List all supplier debts (Hutang)",
     *     tags={"Report - A/R & A/P"},
     *     security={{"bearerAuth": {}}},
     *     @OA\Response(
     *         response="200", 
     *         description="Successful",
     *         @OA\JsonContent(
     *             @OA\Property(property="data", type="array", @OA\Items(ref="#/components/schemas/AccountPayable"))
     *         )
     *     )
     * )
     */
    public function indexPayables(Request $request)
    {
        $tenantId = auth()->user()->tenant_id;
        $status = $request->query('status');

        $query = DB::table('account_payables')
            ->join('suppliers', 'account_payables.supplier_id', '=', 'suppliers.id')
            ->where('account_payables.tenant_id', $tenantId)
            ->select([
                'account_payables.*',
                'suppliers.name as name',
                'account_payables.amount_due as amount'
            ]);

        if ($status) {
            $query->where('account_payables.status', $status);
        }

        return response()->json([
            'message' => 'Daftar hutang berhasil diambil.',
            'data' => $query->get()
        ]);
    }

    /**
     * @OA\Post(
     *     path="/api/report/receivables/{id}/pay",
     *     summary="Register a payment for a customer credit",
     *     tags={"Report - A/R & A/P"},
     *     security={{"bearerAuth": {}}},
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="string", format="uuid")),
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"amount", "payment_method"},
     *             @OA\Property(property="amount", type="number", example=100000),
     *             @OA\Property(property="payment_method", type="string", example="transfer"),
     *             @OA\Property(property="notes", type="string", nullable=true)
     *         )
     *     ),
     *     @OA\Response(
     *         response="200", 
     *         description="Payment Registered",
     *         @OA\JsonContent(ref="#/components/schemas/AccountReceivable")
     *     )
     * )
     */
    public function payReceivable(Request $request, $id)
    {
        $tenantId = auth()->user()->tenant_id;
        $receivable = AccountReceivable::where('tenant_id', $tenantId)->findOrFail($id);

        if ($receivable->status === 'paid') {
            return response()->json(['message' => 'Piutang ini sudah lunas.'], 400);
        }

        $validated = $request->validate([
            'amount' => 'required|numeric|min:1',
            'payment_method' => 'required|string',
            'notes' => 'nullable|string'
        ]);

        try {
            DB::beginTransaction();

            // 1. Log Payment
            ReportPayment::create([
                'tenant_id' => $tenantId,
                'type' => 'receivable',
                'receivable_id' => $receivable->id,
                'payment_method' => $validated['payment_method'],
                'amount' => $validated['amount'],
                'payment_date' => now()->toDateString(),
                'notes' => $validated['notes'] ?? null
            ]);

            // 2. Update Receivable status
            $receivable->amount_due -= $validated['amount'];
            if ($receivable->amount_due <= 0) {
                $receivable->amount_due = 0;
                $receivable->status = 'paid';
            } else {
                $receivable->status = 'partial';
            }
            $receivable->save();

            // 3. Update Sales Order status if applicable
            $sourceOrder = DB::table('sales_orders')->where('id', $receivable->source_id)->first();
            if ($sourceOrder) {
                $status = ($receivable->status === 'paid') ? 'paid' : 'partial';
                DB::table('sales_orders')->where('id', $receivable->source_id)->update(['payment_status' => $status]);
            }

            DB::commit();

            return response()->json([
                'message' => 'Pembayaran piutang berhasil dicatat.',
                'data' => $receivable
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('PayReceivable Error: ' . $e->getMessage(), ['exception' => $e]);
            return response()->json(['message' => 'Gagal mencatat pembayaran piutang: ' . $e->getMessage()], 500);
        }
    }

    /**
     * @OA\Post(
     *     path="/api/report/payables/{id}/pay",
     *     summary="Register a payment for a supplier debt",
     *     tags={"Report - A/R & A/P"},
     *     security={{"bearerAuth": {}}},
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="string", format="uuid")),
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"amount", "payment_method"},
     *             @OA\Property(property="amount", type="number", example=500000),
     *             @OA\Property(property="payment_method", type="string", example="transfer"),
     *             @OA\Property(property="notes", type="string", nullable=true)
     *         )
     *     ),
     *     @OA\Response(response="200", description="Payment Registered")
     * )
     */
    public function payPayable(Request $request, $id)
    {
        $tenantId = auth()->user()->tenant_id;
        $payable = AccountPayable::where('tenant_id', $tenantId)->findOrFail($id);

        if ($payable->status === 'paid') {
            return response()->json(['message' => 'Hutang ini sudah lunas.'], 400);
        }

        $validated = $request->validate([
            'amount' => 'required|numeric|min:1',
            'payment_method' => 'required|string',
            'notes' => 'nullable|string'
        ]);

        try {
            DB::beginTransaction();

            // 1. Log Payment
            ReportPayment::create([
                'tenant_id' => $tenantId,
                'type' => 'payable',
                'payable_id' => $payable->id,
                'payment_method' => $validated['payment_method'],
                'amount' => $validated['amount'],
                'payment_date' => now()->toDateString(),
                'notes' => $validated['notes'] ?? null
            ]);

            // 2. Update Payable status
            $payable->amount_due -= $validated['amount'];
            if ($payable->amount_due <= 0) {
                $payable->amount_due = 0;
                $payable->status = 'paid';
            } else {
                $payable->status = 'partial';
            }
            $payable->save();

            DB::commit();

            return response()->json([
                'message' => 'Pembayaran hutang berhasil dicatat.',
                'data' => $payable
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('PayPayable Error: ' . $e->getMessage(), ['exception' => $e]);
            return response()->json(['message' => 'Gagal mencatat pembayaran hutang: ' . $e->getMessage()], 500);
        }
    }
}
