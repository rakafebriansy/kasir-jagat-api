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
     *     summary="List all customer credits (Piutang) with filtering and pagination",
     *     tags={"Report - A/R & A/P"},
     *     security={{"bearerAuth": {}}},
     *     @OA\Parameter(name="q", in="query", description="Search by customer name or document number", @OA\Schema(type="string")),
     *     @OA\Parameter(name="status", in="query", description="Filter by status (unpaid, partial, paid)", @OA\Schema(type="string")),
     *     @OA\Parameter(name="start_date", in="query", description="Filter by due date from (YYYY-MM-DD)", @OA\Schema(type="string", format="date")),
     *     @OA\Parameter(name="end_date", in="query", description="Filter by due date to (YYYY-MM-DD)", @OA\Schema(type="string", format="date")),
     *     @OA\Parameter(name="sort_by", in="query", description="Field to sort by (amount, name, created_at, due_date)", @OA\Schema(type="string")),
     *     @OA\Parameter(name="order", in="query", description="Sort order (asc, desc)", @OA\Schema(type="string")),
     *     @OA\Parameter(name="limit", in="query", description="Pagination limit", @OA\Schema(type="integer")),
     *     @OA\Parameter(name="page", in="query", description="Pagination page", @OA\Schema(type="integer")),
     *     @OA\Response(
     *         response="200", 
     *         description="Successful",
     *         @OA\JsonContent(
     *             @OA\Property(property="message", type="string"),
     *             @OA\Property(property="data", type="array", @OA\Items(ref="#/components/schemas/AccountReceivable")),
     *             @OA\Property(property="meta", type="object")
     *         )
     *     )
     * )
     */
    public function indexReceivables(Request $request)
    {
        $tenantId = auth()->user()->tenant_id;
        $status = $request->query('status');
        $search = $request->query('q') ?? $request->query('search');
        $sortBy = $request->query('sort_order_by') ?? $request->query('sort_by') ?? 'due_date';
        $defaultOrder = ($sortBy === 'due_date') ? 'asc' : 'desc';
        $sortOrder = $request->query('order') ?? $request->query('sort_order') ?? $defaultOrder;
        $limit = $request->query('limit', 10);
        $startDate = $request->query('start_date');
        $endDate = $request->query('end_date');
        $outletId = $request->query('outlet_id');

        $query = DB::table('account_receivables')
            ->leftJoin('customers', 'account_receivables.customer_id', '=', 'customers.id')
            ->where('account_receivables.tenant_id', $tenantId)
            ->select([
                'account_receivables.*',
                'customers.name as name',
                'account_receivables.amount_due as amount'
            ]);

        if ($outletId && $outletId !== 'null' && $outletId !== 'undefined') {
            $query->where('account_receivables.outlet_id', $outletId);
        }

        if ($search) {
            $query->where(function($q) use ($search) {
                if (DB::connection()->getDriverName() === 'pgsql') {
                    $q->where('customers.name', 'ilike', '%' . $search . '%')
                      ->orWhere('account_receivables.reference_number', 'ilike', '%' . $search . '%');
                } else {
                    $searchLower = strtolower($search);
                    $q->where(DB::raw('LOWER(customers.name)'), 'like', '%' . $searchLower . '%')
                      ->orWhere(DB::raw('LOWER(account_receivables.reference_number)'), 'like', '%' . $searchLower . '%');
                }
            });
        }

        if ($status && $status !== 'all') {
            $query->where('account_receivables.status', $status);
        }

        if ($startDate) {
            $query->whereDate('account_receivables.due_date', '>=', $startDate);
        }

        if ($endDate) {
            $query->whereDate('account_receivables.due_date', '<=', $endDate);
        }

        // Handle Sorting
        $allowedSortFields = ['due_date', 'created_at', 'amount_due', 'amount', 'name', 'total_amount'];
        $sortByField = in_array($sortBy, $allowedSortFields) ? $sortBy : 'due_date';
        
        if ($sortByField === 'name') {
            $query->orderBy('customers.name', $sortOrder);
        } elseif ($sortByField === 'amount') {
            $query->orderBy('account_receivables.amount_due', $sortOrder);
        } elseif ($sortByField === 'created_at') {
            $query->orderBy('account_receivables.created_at', $sortOrder);
        } else {
            $query->orderBy('account_receivables.' . $sortByField, $sortOrder);
        }

        $receivables = $query->paginate($limit);

        return response()->json([
            'success' => true,
            'message' => "Daftar piutang berhasil diambil. (Tenant: $tenantId)",
            'data' => $receivables->items(),
            'meta' => [
                'current_page' => $receivables->currentPage(),
                'last_page' => $receivables->lastPage(),
                'per_page' => $receivables->perPage(),
                'total' => $receivables->total(),
            ]
        ]);
    }

    /**
     * @OA\Get(
     *     path="/api/report/payables",
     *     summary="List all supplier debts (Hutang) with filtering and pagination",
     *     tags={"Report - A/R & A/P"},
     *     security={{"bearerAuth": {}}},
     *     @OA\Parameter(name="q", in="query", description="Search by supplier name or document number", @OA\Schema(type="string")),
     *     @OA\Parameter(name="status", in="query", description="Filter by status (unpaid, partial, paid)", @OA\Schema(type="string")),
     *     @OA\Parameter(name="start_date", in="query", description="Filter by due date from (YYYY-MM-DD)", @OA\Schema(type="string", format="date")),
     *     @OA\Parameter(name="end_date", in="query", description="Filter by due date to (YYYY-MM-DD)", @OA\Schema(type="string", format="date")),
     *     @OA\Parameter(name="sort_by", in="query", description="Field to sort by (amount, name, created_at, due_date)", @OA\Schema(type="string")),
     *     @OA\Parameter(name="order", in="query", description="Sort order (asc, desc)", @OA\Schema(type="string")),
     *     @OA\Parameter(name="limit", in="query", description="Pagination limit", @OA\Schema(type="integer")),
     *     @OA\Parameter(name="page", in="query", description="Pagination page", @OA\Schema(type="integer")),
     *     @OA\Response(
     *         response="200", 
     *         description="Successful",
     *         @OA\JsonContent(
     *             @OA\Property(property="message", type="string"),
     *             @OA\Property(property="data", type="array", @OA\Items(ref="#/components/schemas/AccountPayable")),
     *             @OA\Property(property="meta", type="object")
     *         )
     *     )
     * )
     */
    public function indexPayables(Request $request)
    {
        $tenantId = auth()->user()->tenant_id;
        $status = $request->query('status');
        $search = $request->query('q') ?? $request->query('search');
        $sortBy = $request->query('sort_order_by') ?? $request->query('sort_by') ?? 'due_date';
        $defaultOrder = ($sortBy === 'due_date') ? 'asc' : 'desc';
        $sortOrder = $request->query('order') ?? $request->query('sort_order') ?? $defaultOrder;
        $limit = $request->query('limit', 10);
        $startDate = $request->query('start_date');
        $endDate = $request->query('end_date');
        $outletId = $request->query('outlet_id');

        $query = DB::table('account_payables')
            ->leftJoin('suppliers', 'account_payables.supplier_id', '=', 'suppliers.id')
            ->where('account_payables.tenant_id', $tenantId)
            ->select([
                'account_payables.*',
                'suppliers.name as name',
                'account_payables.amount_due as amount'
            ]);

        if ($outletId && $outletId !== 'null' && $outletId !== 'undefined') {
            $query->where('account_payables.outlet_id', $outletId);
        }

        if ($search) {
            $query->where(function($q) use ($search) {
                if (DB::connection()->getDriverName() === 'pgsql') {
                    $q->where('suppliers.name', 'ilike', '%' . $search . '%')
                      ->orWhere('account_payables.reference_number', 'ilike', '%' . $search . '%');
                } else {
                    $searchLower = strtolower($search);
                    $q->where(DB::raw('LOWER(suppliers.name)'), 'like', '%' . $searchLower . '%')
                      ->orWhere(DB::raw('LOWER(account_payables.reference_number)'), 'like', '%' . $searchLower . '%');
                }
            });
        }

        if ($status && $status !== 'all') {
            $query->where('account_payables.status', $status);
        }

        if ($startDate) {
            $query->whereDate('account_payables.due_date', '>=', $startDate);
        }

        if ($endDate) {
            $query->whereDate('account_payables.due_date', '<=', $endDate);
        }

        // Handle Sorting
        $allowedSortFields = ['due_date', 'created_at', 'amount_due', 'amount', 'name', 'total_amount'];
        $sortByField = in_array($sortBy, $allowedSortFields) ? $sortBy : 'due_date';

        if ($sortByField === 'name') {
            $query->orderBy('suppliers.name', $sortOrder);
        } elseif ($sortByField === 'amount') {
            $query->orderBy('account_payables.amount_due', $sortOrder);
        } elseif ($sortByField === 'created_at') {
            $query->orderBy('account_payables.created_at', $sortOrder);
        } else {
            $query->orderBy('account_payables.' . $sortByField, $sortOrder);
        }

        $payables = $query->paginate($limit);

        return response()->json([
            'success' => true,
            'message' => "Daftar hutang berhasil diambil. (Tenant: $tenantId)",
            'data' => $payables->items(),
            'meta' => [
                'current_page' => $payables->currentPage(),
                'last_page' => $payables->lastPage(),
                'per_page' => $payables->perPage(),
                'total' => $payables->total(),
            ]
        ]);
    }

    /**
     * @OA\Get(
     *     path="/api/report/receivables/{id}",
     *     summary="Get receivable detail with payments",
     *     tags={"Report - A/R & A/P"},
     *     security={{"bearerAuth": {}}},
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="string", format="uuid")),
     *     @OA\Response(response="200", description="Successful")
     * )
     */
    public function showReceivable($id)
    {
        $tenantId = auth()->user()->tenant_id;
        $receivable = AccountReceivable::with(['customer', 'outlet', 'payments' => function($q) {
            $q->orderBy('created_at', 'desc');
        }])->where('tenant_id', $tenantId)->findOrFail($id);
        
        return response()->json([
            'success' => true,
            'data' => $receivable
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

        if ($validated['amount'] > $receivable->amount_due) {
            return response()->json([
                'message' => 'Jumlah pembayaran melebihi sisa piutang (Rp ' . number_format($receivable->amount_due, 0, ',', '.') . ').'
            ], 422);
        }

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

        if ($validated['amount'] > $payable->amount_due) {
            return response()->json([
                'message' => 'Jumlah pembayaran melebihi sisa hutang (Rp ' . number_format($payable->amount_due, 0, ',', '.') . ').'
            ], 422);
        }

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

    /**
     * @OA\Post(
     *     path="/api/report/receivables",
     *     summary="Create a manual receivable (Piutang)",
     *     tags={"Report - A/R & A/P"},
     *     security={{"bearerAuth": {}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"customer_id", "total_amount", "due_date"},
     *             @OA\Property(property="customer_id", type="string", format="uuid"),
     *             @OA\Property(property="total_amount", type="number"),
     *             @OA\Property(property="due_date", type="string", format="date"),
     *             @OA\Property(property="notes", type="string", nullable=true),
     *             @OA\Property(property="reference_number", type="string", nullable=true)
     *         )
     *     ),
     *     @OA\Response(response="201", description="Created")
     * )
     */
    
    public function storeReceivable(Request $request)
    {
        $tenantId = auth()->user()->tenant_id;
        $validated = $request->validate([
            'outlet_id' => 'required|uuid|exists:outlets,id',
            'customer_id' => 'required|uuid|exists:customers,id',
            'total_amount' => 'required|numeric|min:0',
            'due_date' => 'required|date',
            'notes' => 'nullable|string',
            'reference_number' => 'nullable|string|max:50'
        ]);

        try {
            $receivable = AccountReceivable::create([
                'tenant_id' => $tenantId,
                'outlet_id' => $validated['outlet_id'],
                'customer_id' => $validated['customer_id'],
                'source_type' => 'b2b',
                'source_id' => null,
                'reference_number' => $validated['reference_number'] ?? 'MANUAL-' . time(),
                'total_amount' => $validated['total_amount'],
                'amount_due' => $validated['total_amount'],
                'status' => 'unpaid',
                'due_date' => $validated['due_date'],
                'notes' => $validated['notes']
            ]);

            return response()->json(['message' => 'Piutang manual berhasil dicatat.', 'data' => $receivable], 201);
        } catch (\Exception $e) {
            Log::error('StoreReceivable Error: ' . $e->getMessage());
            return response()->json(['message' => 'Gagal mencatat piutang: ' . $e->getMessage()], 500);
        }
    }

    /**
     * @OA\Put(
     *     path="/api/report/receivables/{id}",
     *     summary="Update a manual receivable",
     *     tags={"Report - A/R & A/P"},
     *     security={{"bearerAuth": {}}},
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="string", format="uuid")),
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             @OA\Property(property="total_amount", type="number"),
     *             @OA\Property(property="due_date", type="string", format="date"),
     *             @OA\Property(property="notes", type="string")
     *         )
     *     ),
     *     @OA\Response(response="200", description="Updated")
     * )
     */
    public function updateReceivable(Request $request, $id)
    {
        $tenantId = auth()->user()->tenant_id;
        $receivable = AccountReceivable::where('tenant_id', $tenantId)->findOrFail($id);

        $validated = $request->validate([
            'total_amount' => 'sometimes|required|numeric|min:0',
            'due_date' => 'sometimes|required|date',
            'notes' => 'nullable|string'
        ]);

        try {
            if (isset($validated['total_amount'])) {
                // Adjust amount_due based on new total_amount and existing payments
                $paidAmount = $receivable->total_amount - $receivable->amount_due;
                $receivable->amount_due = max(0, $validated['total_amount'] - $paidAmount);
                if ($receivable->amount_due == 0 && $validated['total_amount'] > 0) {
                    $receivable->status = 'paid';
                } elseif ($receivable->amount_due < $validated['total_amount']) {
                    $receivable->status = 'partial';
                } else {
                    $receivable->status = 'unpaid';
                }
            }

            $receivable->fill($validated);
            $receivable->save();

            return response()->json(['message' => 'Data piutang berhasil diperbarui.', 'data' => $receivable]);
        } catch (\Exception $e) {
            Log::error('UpdateReceivable Error: ' . $e->getMessage());
            return response()->json(['message' => 'Gagal memperbarui piutang: ' . $e->getMessage()], 500);
        }
    }

    /**
     * @OA\Delete(
     *     path="/api/report/receivables/{id}",
     *     summary="Delete a manual receivable",
     *     tags={"Report - A/R & A/P"},
     *     security={{"bearerAuth": {}}},
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="string", format="uuid")),
     *     @OA\Response(response="200", description="Deleted")
     * )
     */
    public function destroyReceivable($id)
    {
        $tenantId = auth()->user()->tenant_id;
        $receivable = AccountReceivable::where('tenant_id', $tenantId)->findOrFail($id);

        try {
            $receivable->delete();
            return response()->json(['message' => 'Piutang berhasil dihapus.']);
        } catch (\Exception $e) {
            Log::error('DestroyReceivable Error: ' . $e->getMessage());
            return response()->json(['message' => 'Gagal menghapus piutang.'], 500);
        }
    }

    /**
     * @OA\Get(
     *     path="/api/report/payables/{id}",
     *     summary="Get payable detail with payments",
     *     tags={"Report - A/R & A/P"},
     *     security={{"bearerAuth": {}}},
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="string", format="uuid")),
     *     @OA\Response(response="200", description="Successful")
     * )
     */
    public function showPayable($id)
    {
        $tenantId = auth()->user()->tenant_id;
        $payable = AccountPayable::with(['supplier', 'outlet', 'payments' => function($q) {
            $q->orderBy('created_at', 'desc');
        }])->where('tenant_id', $tenantId)->findOrFail($id);
        
        return response()->json([
            'success' => true,
            'data' => $payable
        ]);
    }

    /**
     * @OA\Post(
     *     path="/api/report/payables",
     *     summary="Create a manual payable (Hutang)",
     *     tags={"Report - A/R & A/P"},
     *     security={{"bearerAuth": {}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"supplier_id", "total_amount", "due_date"},
     *             @OA\Property(property="supplier_id", type="string", format="uuid"),
     *             @OA\Property(property="total_amount", type="number"),
     *             @OA\Property(property="due_date", type="string", format="date"),
     *             @OA\Property(property="notes", type="string", nullable=true),
     *             @OA\Property(property="reference_number", type="string", nullable=true)
     *         )
     *     ),
     *     @OA\Response(response="201", description="Created")
     * )
     */
    public function storePayable(Request $request)
    {
        $tenantId = auth()->user()->tenant_id;
        $validated = $request->validate([
            'outlet_id' => 'required|uuid|exists:outlets,id',
            'supplier_id' => 'required|uuid|exists:suppliers,id',
            'total_amount' => 'required|numeric|min:0',
            'due_date' => 'required|date',
            'notes' => 'nullable|string',
            'reference_number' => 'nullable|string|max:50'
        ]);

        try {
            $payable = AccountPayable::create([
                'tenant_id' => $tenantId,
                'outlet_id' => $validated['outlet_id'],
                'supplier_id' => $validated['supplier_id'],
                'source_type' => 'b2b',
                'source_id' => null,
                'reference_number' => $validated['reference_number'] ?? 'MANUAL-' . time(),
                'total_amount' => $validated['total_amount'],
                'amount_due' => $validated['total_amount'],
                'status' => 'unpaid',
                'due_date' => $validated['due_date'],
                'notes' => $validated['notes']
            ]);

            return response()->json(['message' => 'Hutang manual berhasil dicatat.', 'data' => $payable], 201);
        } catch (\Exception $e) {
            Log::error('StorePayable Error: ' . $e->getMessage());
            return response()->json(['message' => 'Gagal mencatat hutang: ' . $e->getMessage()], 500);
        }
    }

    /**
     * @OA\Put(
     *     path="/api/report/payables/{id}",
     *     summary="Update a manual payable",
     *     tags={"Report - A/R & A/P"},
     *     security={{"bearerAuth": {}}},
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="string", format="uuid")),
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             @OA\Property(property="total_amount", type="number"),
     *             @OA\Property(property="due_date", type="string", format="date"),
     *             @OA\Property(property="notes", type="string")
     *         )
     *     ),
     *     @OA\Response(response="200", description="Updated")
     * )
     */
    public function updatePayable(Request $request, $id)
    {
        $tenantId = auth()->user()->tenant_id;
        $payable = AccountPayable::where('tenant_id', $tenantId)->findOrFail($id);

        $validated = $request->validate([
            'total_amount' => 'sometimes|required|numeric|min:0',
            'due_date' => 'sometimes|required|date',
            'notes' => 'nullable|string'
        ]);

        try {
            if (isset($validated['total_amount'])) {
                $paidAmount = $payable->total_amount - $payable->amount_due;
                $payable->amount_due = max(0, $validated['total_amount'] - $paidAmount);
                if ($payable->amount_due == 0 && $validated['total_amount'] > 0) {
                    $payable->status = 'paid';
                } elseif ($payable->amount_due < $validated['total_amount']) {
                    $payable->status = 'partial';
                } else {
                    $payable->status = 'unpaid';
                }
            }

            $payable->fill($validated);
            $payable->save();

            return response()->json(['message' => 'Data hutang berhasil diperbarui.', 'data' => $payable]);
        } catch (\Exception $e) {
            Log::error('UpdatePayable Error: ' . $e->getMessage());
            return response()->json(['message' => 'Gagal memperbarui hutang: ' . $e->getMessage()], 500);
        }
    }

    /**
     * @OA\Delete(
     *     path="/api/report/payables/{id}",
     *     summary="Delete a manual payable",
     *     tags={"Report - A/R & A/P"},
     *     security={{"bearerAuth": {}}},
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="string", format="uuid")),
     *     @OA\Response(response="200", description="Deleted")
     * )
     */
    public function destroyPayable($id)
    {
        $tenantId = auth()->user()->tenant_id;
        $payable = AccountPayable::where('tenant_id', $tenantId)->findOrFail($id);

        try {
            $payable->delete();
            return response()->json(['message' => 'Hutang berhasil dihapus.']);
        } catch (\Exception $e) {
            Log::error('DestroyPayable Error: ' . $e->getMessage());
            return response()->json(['message' => 'Gagal menghapus hutang.'], 500);
        }
    }
}
