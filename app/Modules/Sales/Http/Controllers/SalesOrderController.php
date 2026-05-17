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
        $user = auth()->user();
        $tenantId = $user->tenant_id;
        $customerId = $request->query('customer_id');
        $startDate = $request->query('start_date');
        $endDate = $request->query('end_date');
        $outletId = $request->query('outlet_id');
        $limit = $request->query('limit') ?? $request->query('per_page') ?? 20;

        $query = SalesOrder::with(['lines', 'customer', 'user', 'outlet', 'receivable', 'payments'])
            ->where('tenant_id', $tenantId);

        // Filter by role-based access
        if ($user->role === 'employee') {
            $accessibleIds = $user->accessibleOutlets()->pluck('outlets.id')->toArray();
            
            if ($outletId) {
                if (in_array($outletId, $accessibleIds)) {
                    $query->where('outlet_id', $outletId);
                } else {
                    // Restriction: employee can't see other outlets
                    $query->whereRaw('1=0'); 
                }
            } else {
                $query->whereIn('outlet_id', $accessibleIds);
            }
        } elseif ($outletId) {
            $query->where('outlet_id', $outletId);
        }

        if ($customerId) {
            $query->where('customer_id', $customerId);
        }

        if ($startDate) {
            $start = \Carbon\Carbon::parse($startDate, 'Asia/Jakarta')->startOfDay();
            $query->where('created_at', '>=', $start);
        }
        
        if ($endDate) {
            $end = \Carbon\Carbon::parse($endDate, 'Asia/Jakarta')->endOfDay();
            $query->where('created_at', '<=', $end);
        }

        $orders = $query->orderBy('created_at', 'desc')->paginate($limit);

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
     *             required={"outlet_id", "items"},
     *             @OA\Property(property="outlet_id", type="string", format="uuid"),
     *             @OA\Property(property="customer_id", type="string", format="uuid", nullable=true),
     *             @OA\Property(property="pricelist_id", type="string", format="uuid", nullable=true),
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
            'pricelist_id' => 'nullable|uuid|exists:pricelists,id',
            'discount_amount' => 'numeric|min:0',
            'additional_charges' => 'nullable|array',
            'additional_charges.*.name' => 'required_with:additional_charges|string',
            'additional_charges.*.amount' => 'required_with:additional_charges|numeric|min:0',
            'items' => 'required|array|min:1',
            'items.*.item_id' => 'required|uuid|exists:items,id',
            'items.*.item_variant_id' => 'nullable|uuid|exists:item_variants,id',
            'items.*.quantity' => 'required|numeric|gt:0',
            'items.*.price_unit' => 'required|numeric|min:0',
            'items.*.discount_amount' => 'numeric|min:0',
            'cash_amount' => 'nullable|numeric|min:0',
            'change_amount' => 'nullable|numeric|min:0',
            'payment_method' => 'nullable|string',
            'amount_paid' => 'nullable|numeric|min:0',
            'notes' => 'nullable|string|max:500',
        ]);

        if ($user->role === 'employee') {
            $accessibleOutlets = $user->accessibleOutlets()->pluck('outlets.id')->toArray();
            if (!in_array($validated['outlet_id'], $accessibleOutlets)) {
                return response()->json(['message' => 'Anda tidak memiliki akses ke outlet ini.'], 403);
            }
        } else {
            // Validasi outlet ownership untuk role owner/tenant
            $outlet = \App\Modules\Core\Models\Outlet::where('id', $validated['outlet_id'])
                ->where('tenant_id', $tenantId)->first();
            if (!$outlet) {
                return response()->json(['message' => 'Outlet tidak valid atau tidak dapat diakses.'], 403);
            }
        }

        // Validasi: jika pricelist_id dikirim, pastikan customer tergabung di pricelist tersebut
        if (!empty($validated['pricelist_id']) && !empty($validated['customer_id'])) {
            $customer = \App\Modules\Partner\Models\Customer::find($validated['customer_id']);
            if (!$customer || $customer->pricelist_id !== $validated['pricelist_id']) {
                return response()->json([
                    'message' => 'Pelanggan tidak tergabung dalam skema harga yang dipilih.'
                ], 422);
            }
        }

        try {
            DB::beginTransaction();

            $itemIds = collect($validated['items'])->pluck('item_id')->unique()->toArray();
            $variantIds = collect($validated['items'])->pluck('item_variant_id')->filter()->unique()->toArray();

            // Pre-fetch related models to solve N+1 with tenant isolation
            $itemsMaster = \App\Modules\MasterData\Models\Item::where('tenant_id', $tenantId)
                ->whereIn('id', $itemIds)
                ->get()
                ->keyBy(fn($item) => (string)$item->id);

            $variantsMaster = !empty($variantIds) 
                ? \App\Modules\MasterData\Models\ItemVariant::whereIn('id', $variantIds)
                    ->whereHas('item', function($q) use ($tenantId) {
                        $q->where('tenant_id', $tenantId);
                    })
                    ->get()
                    ->keyBy(fn($v) => (string)$v->id) 
                : collect();

            $pricelistItems = collect();
            if (!empty($validated['pricelist_id'])) {
                $pricelistItems = \App\Modules\Sales\Models\PricelistItem::where('pricelist_id', $validated['pricelist_id'])
                    ->whereIn('item_id', $itemIds)
                    ->get()
                    ->keyBy(function($item) {
                        return (string)$item->item_id . '_' . ($item->item_variant_id ?? 'null');
                    });
            }

            $subtotal = 0;
            $totalAdditionalCharges = 0;
            $totalCost = 0;
            $preparedLines = [];

            if (!empty($validated['additional_charges'])) {
                foreach ($validated['additional_charges'] as $charge) {
                    $totalAdditionalCharges += $charge['amount'];
                }
            }

            // Single loop to validate stock, calculate subtotal, and prepare lines
            foreach ($validated['items'] as $itemData) {
                $itemId = $itemData['item_id'];
                $variantId = $itemData['item_variant_id'] ?? null;
                $quantity = (float) $itemData['quantity'];
                $priceUnit = $itemData['price_unit'];
                $discountAmount = $itemData['discount_amount'] ?? 0;

                // Override price with pricelist
                if (!empty($validated['pricelist_id'])) {
                    $plKey = $itemId . '_' . ($variantId ?? 'null');
                    if ($pricelistItems->has($plKey)) {
                        $priceUnit = $pricelistItems->get($plKey)->price;
                    }
                } else {
                    $itemModel = $itemsMaster->get($itemId);
                    $costPrice = (float) ($itemModel->cost_price ?? 0);
                    if ($priceUnit < $costPrice) {
                        throw new \Exception("Harga jual (Rp " . number_format($priceUnit, 0, ',', '.') . ") tidak boleh di bawah harga modal (Rp " . number_format($costPrice, 0, ',', '.') . ") untuk item " . ($itemModel->name ?? $itemId));
                    }
                }

                $lineTotal = ($quantity * $priceUnit) - $discountAmount;
                $subtotal += $lineTotal;

                // Resolve Default variant ID for the item (unified stock concept)
                $defaultVariant = \App\Modules\MasterData\Models\ItemVariant::where('item_id', $itemId)
                    ->where('name', 'Default')
                    ->first();
                $effectiveVariantId = $defaultVariant ? $defaultVariant->id : $variantId;

                // Lock and validate stock with tenant isolation using the Default variant
                $stock = \App\Modules\Inventory\Models\Stock::where([
                    'tenant_id' => $tenantId,
                    'outlet_id' => $validated['outlet_id'],
                    'item_id' => $itemId,
                    'item_variant_id' => $effectiveVariantId
                ])->lockForUpdate()->first();

                // Fallback for transition: if stock row for Default variant is missing, check under variant_id = null
                if (!$stock) {
                    $stock = \App\Modules\Inventory\Models\Stock::where([
                        'tenant_id' => $tenantId,
                        'outlet_id' => $validated['outlet_id'],
                        'item_id' => $itemId,
                        'item_variant_id' => null
                    ])->lockForUpdate()->first();
                    
                    if ($stock) {
                        // Migrate this stock row to the Default variant ID
                        $stock->update(['item_variant_id' => $effectiveVariantId]);
                    }
                }

                if (!$stock || (float)$stock->quantity < $quantity) {
                    throw new \Exception("Stok tidak mencukupi untuk item ID {$itemId}. Tersedia: " . ($stock->quantity ?? 0));
                }
                
                // Deduct and save stock immediately
                $stock->quantity -= $quantity;
                $stock->save();

                $itemModel = $itemsMaster->get($itemId);
                $variantModel = $variantId ? ($variantsMaster->get($variantId) ?? \App\Modules\MasterData\Models\ItemVariant::find($variantId)) : null;

                $preparedLines[] = [
                    'item_id' => $itemId,
                    'item_variant_id' => $variantId,
                    'effective_variant_id' => $effectiveVariantId,
                    'item_name' => $itemModel->name ?? 'Item',
                    'variant_name' => $variantModel?->name ?? null,
                    'quantity' => $quantity,
                    'price_unit' => $priceUnit,
                    'cost_price' => $costPrice = (float) ($itemModel->cost_price ?? 0),
                    'discount_amount' => $discountAmount,
                    'total_price' => $lineTotal,
                ];
                $totalCost += $costPrice * $quantity;
            }

            $totalAmount = $subtotal - ($validated['discount_amount'] ?? 0) + $totalAdditionalCharges;

            // Create Sales Order
            $order = SalesOrder::create([
                'tenant_id' => $tenantId,
                'outlet_id' => $validated['outlet_id'],
                'customer_id' => $validated['customer_id'] ?? null,
                'pricelist_id' => $validated['pricelist_id'] ?? null,
                'user_id' => $user->id,
                'order_number' => 'SO/' . date('Ymd') . '/' . strtoupper(bin2hex(random_bytes(4))),
                'subtotal' => $subtotal,
                'discount_amount' => $validated['discount_amount'] ?? 0,
                'additional_charges' => $validated['additional_charges'] ?? null,
                'total_amount' => $totalAmount,
                'cash_amount' => $validated['cash_amount'] ?? null,
                'change_amount' => $validated['change_amount'] ?? null,
                'payment_status' => ($validated['amount_paid'] ?? 0) < $totalAmount 
                    ? (($validated['amount_paid'] ?? 0) > 0 ? 'partial' : 'unpaid') 
                    : 'paid',
                'order_status' => 'confirmed',
                'source' => 'b2b',
                'payment_method' => $validated['payment_method'] ?? 'cash',
                'notes' => $validated['notes'] ?? null,
                'gross_profit' => $subtotal - $totalCost - ($validated['discount_amount'] ?? 0) + $totalAdditionalCharges,
            ]);

            // Record initial payment if any
            if (($validated['amount_paid'] ?? 0) > 0) {
                \App\Modules\Sales\Models\Payment::create([
                    'tenant_id' => $tenantId,
                    'sales_order_id' => $order->id,
                    'payment_method' => $validated['payment_method'] ?? 'cash',
                    'amount' => $validated['amount_paid'],
                    'payment_date' => now()->toDateString()
                ]);
            }

            // Create Outbound
            $outbound = \App\Modules\Inventory\Models\StockOutbound::create([
                'tenant_id' => $tenantId,
                'outlet_id' => $validated['outlet_id'],
                'customer_id' => $validated['customer_id'] ?? null,
                'reference_number' => $order->order_number,
                'outbound_date' => now(),
                'type' => 'sale'
            ]);

            // Create lines and histories
            foreach ($preparedLines as $line) {
                SalesOrderLine::create([
                    'sales_order_id' => $order->id,
                    'item_id' => $line['item_id'],
                    'item_variant_id' => $line['item_variant_id'], // Keep selected variant
                    'item_name' => $line['item_name'],
                    'variant_name' => $line['variant_name'],
                    'quantity' => $line['quantity'],
                    'price_unit' => $line['price_unit'],
                    'cost_price' => $line['cost_price'],
                    'discount_amount' => $line['discount_amount'],
                    'total_price' => $line['total_price'],
                ]);

                \App\Modules\Inventory\Models\StockOutboundLine::create([
                    'stock_outbound_id' => $outbound->id,
                    'item_id' => $line['item_id'],
                    'item_variant_id' => $line['effective_variant_id'], // Use Default variant
                    'item_name' => $line['item_name'],
                    'variant_name' => $line['variant_name'],
                    'quantity' => $line['quantity'],
                    'price_unit' => $line['price_unit']
                ]);

                \App\Modules\Inventory\Models\StockHistory::create([
                    'tenant_id' => $tenantId,
                    'outlet_id' => $validated['outlet_id'],
                    'item_id' => $line['item_id'],
                    'item_variant_id' => $line['effective_variant_id'], // Use Default variant
                    'item_name' => $line['item_name'],
                    'variant_name' => $line['variant_name'],
                    'quantity_change' => -$line['quantity'],
                    'reference_type' => 'sale',
                    'reference_id' => $order->id,
                    'date' => now()
                ]);
            }

            // Record credit if order is not fully paid and has customer
            \App\Modules\Report\Services\ReportService::recordSalesCredit($order);

            DB::commit();

            return response()->json([
                'message' => 'Pesanan berhasil dibuat.',
                'data' => $order->load(['lines', 'payments', 'outlet', 'user', 'customer'])
            ], 201);

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('SalesOrder Creation Error: ' . $e->getMessage(), ['exception' => $e]);
            return response()->json(['message' => 'Gagal membuat pesanan: ' . $e->getMessage()], 500);
        }
    }
}
