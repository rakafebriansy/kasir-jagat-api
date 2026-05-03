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
            'items' => 'required|array|min:1',
            'items.*.item_id' => 'required|uuid|exists:items,id',
            'items.*.item_variant_id' => 'nullable|uuid|exists:item_variants,id',
            'items.*.quantity' => 'required|numeric|gt:0',
            'items.*.price_unit' => 'required|numeric|min:0'
        ]);

        try {
            DB::beginTransaction();

            $subtotal = 0;
            // 1. Pre-validate Stock
            foreach ($validated['items'] as $item) {
                $subtotal += ($item['quantity'] * $item['price_unit']);

                $variantId = $item['item_variant_id'] ?? null;
                
                // Fallback: If no variant ID is provided, try to find the first variant of the item
                if (!$variantId) {
                    $variantId = DB::table('item_variants')
                        ->where('item_id', $item['item_id'])
                        ->value('id');
                }

                $stock = Stock::where([
                    'outlet_id' => $validated['outlet_id'],
                    'item_id' => $item['item_id'],
                    'item_variant_id' => $variantId,
                ])->lockForUpdate()->first();

                $currentQty = $stock ? $stock->quantity : 0;
                
                if ($currentQty < $item['quantity']) {
                    DB::rollBack();
                    return response()->json([
                        'message' => 'Stok tidak mencukupi untuk memproses pesanan ini. Sisa stok: ' . $currentQty
                    ], 400);
                }
            }

            // 1. Create Sales Order (Paid)
            $order = SalesOrder::create([
                'tenant_id' => $tenantId,
                'outlet_id' => $validated['outlet_id'],
                'customer_id' => $validated['customer_id'] ?? null,
                'user_id' => $user->id,
                'order_number' => 'POS/' . date('Ymd') . '/' . strtoupper(bin2hex(random_bytes(3))),
                'date' => now()->toDateString(),
                'subtotal' => $subtotal,
                'discount_amount' => 0,
                'total_amount' => $subtotal,
                'payment_status' => 'paid',
                'order_status' => 'confirmed',
                'source' => 'pos'
            ]);

            // 2. Create Stock Outbound
            $outbound = \App\Modules\Inventory\Models\StockOutbound::create([
                'tenant_id' => $tenantId,
                'outlet_id' => $validated['outlet_id'],
                'customer_id' => $validated['customer_id'] ?? null,
                'reference_number' => $order->order_number,
                'outbound_date' => now()->toDateString(),
                'type' => 'sale'
            ]);

            // 3. Create Order Lines & Update Inventory
            foreach ($validated['items'] as $itemData) {
                // Ensure item_variant_id is resolved to default variant if null
                $variantId = $itemData['item_variant_id'] ?? null;
                if (!$variantId) {
                    $variantId = DB::table('item_variants')
                        ->where('item_id', $itemData['item_id'])
                        ->value('id');
                }

                $itemInfo = DB::table('items')->where('id', $itemData['item_id'])->first(['name']);
                $variantInfo = DB::table('item_variants')->where('id', $variantId)->first(['name']);

                SalesOrderLine::create([
                    'sales_order_id' => $order->id,
                    'item_id' => $itemData['item_id'],
                    'item_variant_id' => $variantId,
                    'item_name' => $itemInfo->name ?? 'Item',
                    'variant_name' => $variantInfo->name ?? null,
                    'quantity' => $itemData['quantity'],
                    'price_unit' => $itemData['price_unit'],
                    'total_price' => $itemData['quantity'] * $itemData['price_unit']
                ]);

                // Deduction logic to Inventory module
                $stock = Stock::where([
                    'outlet_id' => $validated['outlet_id'],
                    'item_id' => $itemData['item_id'],
                    'item_variant_id' => $variantId,
                ])->first();

                if ($stock) {
                    $stock->decrement('quantity', $itemData['quantity']);
                }

                // Create Outbound Line
                \App\Modules\Inventory\Models\StockOutboundLine::create([
                    'stock_outbound_id' => $outbound->id,
                    'item_id' => $itemData['item_id'],
                    'item_variant_id' => $variantId,
                    'quantity' => $itemData['quantity'],
                    'price_unit' => $itemData['price_unit']
                ]);

                // Record to stock_histories
                StockHistory::create([
                    'tenant_id' => $tenantId,
                    'outlet_id' => $validated['outlet_id'],
                    'item_id' => $itemData['item_id'],
                    'item_variant_id' => $variantId,
                    'quantity_change' => -$itemData['quantity'],
                    'reference_type' => 'sale',
                    'reference_id' => $order->id,
                    'date' => now()
                ]);
            }

            // 4. Create Payment record
            Payment::create([
                'tenant_id' => $tenantId,
                'sales_order_id' => $order->id,
                'payment_method' => $validated['payment_method'],
                'amount' => $validated['amount_paid'],
                'payment_date' => now()->toDateString()
            ]);

            DB::commit();

            return response()->json([
                'message' => 'Transaksi POS berhasil diselesaikan.',
                'data' => $order->load('lines', 'payments')
            ], 201);

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('POS Checkout Error: ' . $e->getMessage(), ['exception' => $e]);
            return response()->json(['message' => 'Gagal memproses transaksi: ' . $e->getMessage()], 500);
        }
    }
}
