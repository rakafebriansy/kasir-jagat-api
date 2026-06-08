<?php

namespace App\Modules\Sales\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Inventory\Models\Stock;
use App\Modules\Inventory\Models\StockHistory;
use App\Modules\Sales\Models\Payment;
use App\Modules\Sales\Models\SalesOrder;
use App\Modules\Sales\Models\SalesOrderLine;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use OpenApi\Annotations as OA;

class PosController extends Controller
{
    /**
     * @OA\Post(
     *     path="/api/sales/pos/checkout",
     *     summary="High-speed POS Checkout",
     *     description="Process a retail sale: creates order, marks as paid, and deducts stock in one atomic transaction.",
     *     tags={"Sales - POS"},
     *     security={{"bearerAuth": {}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"outlet_id", "payment_method", "amount_paid", "items"},
     *             @OA\Property(property="outlet_id", type="string", format="uuid"),
     *             @OA\Property(property="customer_id", type="string", format="uuid", nullable=true),
     *             @OA\Property(property="payment_method", type="string", example="cash"),
     *             @OA\Property(property="amount_paid", type="number", example=50000),
     *             @OA\Property(property="additional_charges", type="array", @OA\Items(
     *                 @OA\Property(property="name", type="string", example="Shipping"),
     *                 @OA\Property(property="amount", type="number", example=10000)
     *             )),
     *             @OA\Property(property="items", type="array", @OA\Items(
     *                 @OA\Property(property="item_id", type="string", format="uuid"),
     *                 @OA\Property(property="item_variant_id", type="string", format="uuid", nullable=true),
     *                 @OA\Property(property="quantity", type="number", example=2),
     *                 @OA\Property(property="price_unit", type="number", example=15000)
     *             ))
     *         )
     *     ),
     *     @OA\Response(response="201", description="Checkout Success")
     * )
     */
    public function checkout(Request $request)
    {
        $user = auth()->user();
        $tenantId = $user->tenant_id;

        $validated = $request->validate([
            'outlet_id' => 'required|uuid|exists:outlets,id',
            'customer_id' => 'nullable|uuid|exists:customers,id',
            'payment_method' => 'required|string',
            'amount_paid' => 'required|numeric|min:0',
            'cash_amount' => 'nullable|numeric|min:0',
            'change_amount' => 'nullable|numeric|min:0',
            'additional_charges' => 'nullable|array',
            'additional_charges.*.name' => 'required_with:additional_charges|string',
            'additional_charges.*.amount' => 'required_with:additional_charges|numeric|min:0',
            'items' => 'required|array|min:1',
            'items.*.item_id' => 'required|uuid|exists:items,id',
            'items.*.item_variant_id' => 'nullable|uuid|exists:item_variants,id',
            'items.*.quantity' => 'required|numeric|gt:0',
            'discount_amount' => 'nullable|numeric|min:0',
            'items.*.price_unit' => 'required|numeric|min:0',
            'items.*.discount_amount' => 'nullable|numeric|min:0',
            'due_date' => 'nullable|date',
            'notes' => 'nullable|string|max:500',
        ]);

        if ($user->role === 'employee') {
            $accessibleOutlets = $user->accessibleOutlets()->pluck('outlets.id')->toArray();
            if (!in_array($validated['outlet_id'], $accessibleOutlets)) {
                return response()->json(['message' => 'Anda tidak memiliki akses ke outlet ini.'], 403);
            }
        }

        try {
            return DB::transaction(function () use ($validated, $user, $tenantId, $request) {
                $subtotal = 0;
                $totalCost = 0;
                $processedItems = [];

                foreach ($validated['items'] as $itemData) {
                    $itemId = $itemData['item_id'];
                    $variantId = $itemData['item_variant_id'] ?? null;
                    $qty = $itemData['quantity'];
                    $priceUnit = $itemData['price_unit'];
                    $discount = $itemData['discount_amount'] ?? 0;

                    // Unified stock concept: we don't query by variant anymore
                    // stock is purely per item_id

                    // Lock and validate stock with tenant isolation (Unified Stock Concept)
                    $stocks = Stock::where([
                        'tenant_id' => $tenantId,
                        'outlet_id' => $validated['outlet_id'],
                        'item_id' => $itemId,
                    ])->lockForUpdate()->get();

                    $totalStock = $stocks->sum('quantity');

                    if ($stocks->isEmpty() || $totalStock < $qty) {
                        throw new \Exception("Stok tidak mencukupi untuk item ID {$itemId}. Tersedia: {$totalStock}");
                    }

                    // Consolidate stock into the first row
                    $stock = $stocks->first();
                    $stock->quantity = $totalStock - $qty;
                    $stock->save();

                    // Delete old fragmented rows
                    if ($stocks->count() > 1) {
                        foreach ($stocks->slice(1) as $extraStock) {
                            $extraStock->delete();
                        }
                    }
                    
                    // Lock the item to safely read cost_price with tenant isolation
                    $itemModel = \App\Modules\MasterData\Models\Item::where('tenant_id', $tenantId)
                        ->where('id', $itemId)
                        ->first();

                    if (!$itemModel) {
                        throw new \Exception("Item tidak ditemukan atau Anda tidak memiliki akses.");
                    }

                    $costPrice = $itemModel->cost_price ?? 0;
                    $variantModel = $variantId 
                        ? \App\Modules\MasterData\Models\ItemVariant::where('item_id', $itemId)->find($variantId) 
                        : null;

                    // Calculate totals
                    $itemSubtotal = ($priceUnit * $qty) - $discount;
                    $subtotal += $itemSubtotal;
                    $totalCost += $costPrice * $qty;

                    $processedItems[] = [
                        'item_id' => $itemId,
                        'item_variant_id' => $variantId, // Original selected variant ID for sales tracking
                        'item_name' => $itemModel->name ?? 'Item',
                        'variant_name' => $variantModel?->name ?? null,
                        'quantity' => $qty,
                        'price_unit' => $priceUnit,
                        'cost_price' => $costPrice,
                        'total_price' => $itemSubtotal,
                        'discount_amount' => $discount
                    ];
                }

                $totalAdditionalCharges = 0;
                if (!empty($validated['additional_charges'])) {
                    foreach ($validated['additional_charges'] as $charge) {
                        $totalAdditionalCharges += (float)$charge['amount'];
                    }
                }

                $totalAmount = $subtotal - ($validated['discount_amount'] ?? 0) + $totalAdditionalCharges;

                // Determine cash and change
                $cashAmount = $validated['cash_amount'] ?? ($validated['payment_method'] === 'cash' ? $validated['amount_paid'] : null);
                $changeAmount = $validated['change_amount'] ?? ($validated['payment_method'] === 'cash' ? max(0, $validated['amount_paid'] - $totalAmount) : null);
                
                $paymentStatus = $validated['amount_paid'] < $totalAmount 
                    ? ($validated['amount_paid'] > 0 ? 'partial' : 'unpaid') 
                    : 'paid';

                $grossProfit = $subtotal - $totalCost - ($validated['discount_amount'] ?? 0) + $totalAdditionalCharges;

                // Create Sales Order
                $order = SalesOrder::create([
                    'tenant_id' => $tenantId,
                    'outlet_id' => $validated['outlet_id'],
                    'customer_id' => $validated['customer_id'] ?? null,
                    'user_id' => $user->id,
                    'order_number' => 'POS/' . date('Ymd') . '/' . strtoupper(bin2hex(random_bytes(4))),
                    'subtotal' => $subtotal,
                    'discount_amount' => $validated['discount_amount'] ?? 0,
                    'additional_charges' => $validated['additional_charges'] ?? null,
                    'total_amount' => $totalAmount,
                    'cash_amount' => $cashAmount,
                    'change_amount' => $changeAmount,
                    'payment_status' => $paymentStatus,
                    'order_status' => 'confirmed',
                    'source' => 'pos',
                    'payment_method' => $validated['payment_method'],
                    'gross_profit' => $grossProfit,
                    'notes' => $validated['notes'] ?? null,
                ]);

                // Create Receivable if not fully paid and customer is identified
                if ($paymentStatus !== 'paid' && $order->customer_id) {
                    \App\Modules\Report\Models\AccountReceivable::create([
                        'tenant_id' => $tenantId,
                        'outlet_id' => $validated['outlet_id'],
                        'customer_id' => $order->customer_id,
                        'source_type' => 'sales_order',
                        'source_id' => $order->id,
                        'reference_number' => $order->order_number,
                        'total_amount' => $totalAmount,
                        'amount_due' => $totalAmount - $validated['amount_paid'],
                        'status' => $paymentStatus,
                        'due_date' => $request->filled('due_date') ? \Carbon\Carbon::parse($request->input('due_date')) : now()->addDays(30),
                    ]);
                }

                // Create Outbound
                $outbound = \App\Modules\Inventory\Models\StockOutbound::create([
                    'tenant_id' => $tenantId,
                    'outlet_id' => $validated['outlet_id'],
                    'customer_id' => $validated['customer_id'] ?? null,
                    'reference_number' => $order->order_number,
                    'outbound_date' => now()->toDateString(),
                    'type' => 'sale'
                ]);

                foreach ($processedItems as $item) {
                    SalesOrderLine::create([
                        'sales_order_id' => $order->id,
                        'item_id' => $item['item_id'],
                        'item_variant_id' => $item['item_variant_id'],
                        'item_name' => $item['item_name'],
                        'variant_name' => $item['variant_name'],
                        'quantity' => $item['quantity'],
                        'price_unit' => $item['price_unit'],
                        'cost_price' => $item['cost_price'],
                        'total_price' => $item['total_price'],
                        'discount_amount' => $item['discount_amount']
                    ]);

                    \App\Modules\Inventory\Models\StockOutboundLine::create([
                        'stock_outbound_id' => $outbound->id,
                        'item_id' => $item['item_id'],
                        'quantity' => $item['quantity'],
                        'price_unit' => $item['price_unit']
                    ]);

                    StockHistory::create([
                        'tenant_id' => $tenantId,
                        'outlet_id' => $validated['outlet_id'],
                        'item_id' => $item['item_id'],
                        'quantity_change' => -$item['quantity'],
                        'reference_type' => 'sale',
                        'reference_id' => $order->id,
                        'date' => now()
                    ]);
                }

                Payment::create([
                    'tenant_id' => $tenantId,
                    'sales_order_id' => $order->id,
                    'payment_method' => $validated['payment_method'],
                    'amount' => $validated['amount_paid'],
                    'payment_date' => now()->toDateString()
                ]);

                return response()->json([
                    'message' => 'Transaksi POS berhasil diselesaikan.',
                    'data' => $order->load(['lines', 'payments', 'outlet', 'user', 'customer'])
                ], 201);
            });
        } catch (\Exception $e) {
            Log::error('POS Checkout Error: ' . $e->getMessage(), ['exception' => $e]);
            return response()->json(['message' => 'Gagal memproses transaksi: ' . $e->getMessage()], 500);
        }
    }
}
