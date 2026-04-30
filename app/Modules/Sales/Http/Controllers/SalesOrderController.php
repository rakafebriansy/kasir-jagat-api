<?php

namespace App\Modules\Sales\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Sales\Models\SalesOrder;
use App\Modules\Sales\Models\SalesOrderLine;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use OpenApi\Annotations as OA;

class SalesOrderController extends Controller
{
    /**
     * @OA\Get(
     *     path="/api/sales/orders",
     *     summary="List all sales orders",
     *     tags={"Sales - Order"},
     *     security={{"bearerAuth": {}}},
     *     @OA\Parameter(name="customer_id", in="query", @OA\Schema(type="string", format="uuid")),
     *     @OA\Response(response="200", description="Successful")
     * )
     */
    public function index(Request $request)
    {
        $tenantId = auth()->user()->tenant_id;
        $customerId = $request->query('customer_id');
        $startDate = $request->query('start_date');
        $endDate = $request->query('end_date');
        $limit = $request->query('limit') ?? $request->query('per_page') ?? 20;

        $query = SalesOrder::with(['lines.item', 'lines.variant', 'customer', 'user'])
            ->where('tenant_id', $tenantId)
            ->orderBy('datetime', 'desc')
            ->orderBy('created_at', 'desc');

        if ($customerId) {
            $query->where('customer_id', $customerId);
        }

        if ($startDate && $endDate) {
            $query->whereBetween('datetime', [$startDate, $endDate]);
        } elseif ($startDate) {
            $query->where('datetime', '>=', $startDate);
        } elseif ($endDate) {
            $query->where('datetime', '<=', $endDate);
        }

        $orders = $query->paginate($limit);

        return response()->json([
            'success' => true,
            'message' => 'Daftar pesanan berhasil diambil.',
            'data' => $orders->items(),
            'meta' => [
                'current_page' => $orders->currentPage(),
                'last_page' => $orders->lastPage(),
                'per_page' => $orders->perPage(),
                'total' => $orders->total(),
            ]
        ]);
    }

    /**
     * @OA\Post(
     *     path="/api/sales/orders",
     *     summary="Create a new sales order (B2B/Manual)",
     *     tags={"Sales - Order"},
     *     security={{"bearerAuth": {}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"outlet_id", "date", "items"},
     *             @OA\Property(property="outlet_id", type="string", format="uuid"),
     *             @OA\Property(property="customer_id", type="string", format="uuid", nullable=true),
     *             @OA\Property(property="date", type="string", format="date", example="2024-03-30"),
     *             @OA\Property(property="discount_amount", type="number", example=5000),
     *             @OA\Property(property="additional_charges", type="array", @OA\Items(
     *                 @OA\Property(property="name", type="string", example="Shipping"),
     *                 @OA\Property(property="amount", type="number", example=10000)
     *             )),
     *             @OA\Property(property="items", type="array", @OA\Items(
     *                 @OA\Property(property="item_id", type="string", format="uuid"),
     *                 @OA\Property(property="item_variant_id", type="string", format="uuid", nullable=true),
     *                 @OA\Property(property="quantity", type="number", example=10),
     *                 @OA\Property(property="price_unit", type="number", example=15000),
     *                 @OA\Property(property="discount_amount", type="number", example=0)
     *             ))
     *         )
     *     ),
     *     @OA\Response(response="201", description="Created")
     * )
     */
    public function store(Request $request)
    {
        $user = auth()->user();
        $tenantId = $user->tenant_id;

        $validated = $request->validate([
            'outlet_id' => 'required|uuid|exists:outlets,id',
            'customer_id' => 'nullable|uuid|exists:customers,id',
            'date' => 'required|date',
            'discount_amount' => 'numeric|min:0',
            'additional_charges' => 'nullable|array',
            'additional_charges.*.name' => 'required_with:additional_charges|string',
            'additional_charges.*.amount' => 'required_with:additional_charges|numeric|min:0',
            'items' => 'required|array|min:1',
            'items.*.item_id' => 'required|uuid|exists:items,id',
            'items.*.item_variant_id' => 'nullable|uuid|exists:item_variants,id',
            'items.*.quantity' => 'required|numeric|gt:0',
            'items.*.price_unit' => 'required|numeric|min:0',
            'items.*.discount_amount' => 'numeric|min:0'
        ]);

        try {
            DB::beginTransaction();

            $subtotal = 0;
            $totalAdditionalCharges = 0;
            
            if (!empty($validated['additional_charges'])) {
                foreach ($validated['additional_charges'] as $charge) {
                    $totalAdditionalCharges += $charge['amount'];
                }
            }

            foreach ($validated['items'] as $item) {
                $subtotal += ($item['quantity'] * $item['price_unit']) - ($item['discount_amount'] ?? 0);
            }

            $totalAmount = $subtotal - ($validated['discount_amount'] ?? 0) + $totalAdditionalCharges;

            $order = SalesOrder::create([
                'tenant_id' => $tenantId,
                'outlet_id' => $validated['outlet_id'],
                'customer_id' => $validated['customer_id'] ?? null,
                'user_id' => $user->id,
                'order_number' => 'SO/' . date('Ymd') . '/' . strtoupper(bin2hex(random_bytes(3))),
                'datetime' => $validated['date'],
                'subtotal' => $subtotal,
                'discount_amount' => $validated['discount_amount'] ?? 0,
                'additional_charges' => $validated['additional_charges'] ?? null,
                'total_amount' => $totalAmount,
                'payment_status' => 'unpaid',
                'order_status' => 'confirmed',
                'source' => 'manual'
            ]);

            foreach ($validated['items'] as $itemData) {
                // Ensure item_variant_id is resolved to default variant if null
                $variantId = $itemData['item_variant_id'] ?? null;
                if (!$variantId) {
                    $variantId = DB::table('item_variants')
                        ->where('item_id', $itemData['item_id'])
                        ->value('id');
                }

                SalesOrderLine::create([
                    'sales_order_id' => $order->id,
                    'item_id' => $itemData['item_id'],
                    'item_variant_id' => $variantId,
                    'quantity' => $itemData['quantity'],
                    'price_unit' => $itemData['price_unit'],
                    'cost_price' => DB::table('item_variants')->where('id', $variantId)->value('cost_price') ?? 0,
                    'discount_amount' => $itemData['discount_amount'] ?? 0,
                    'total_price' => ($itemData['quantity'] * $itemData['price_unit']) - ($itemData['discount_amount'] ?? 0)
                ]);
            }

            // [NEW] Record credit if order is not fully paid and has customer
            \App\Modules\Report\Services\ReportService::recordSalesCredit($order);

            DB::commit();

            return response()->json([
                'message' => 'Pesanan berhasil dibuat.',
                'data' => $order->load('lines')
            ], 201);

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('SalesOrder Creation Error: ' . $e->getMessage(), ['exception' => $e]);
            return response()->json(['message' => 'Gagal membuat pesanan: ' . $e->getMessage()], 500);
        }
    }
}
