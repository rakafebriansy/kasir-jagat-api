<?php

namespace App\Modules\Inventory\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use OpenApi\Annotations as OA;

class StockController extends Controller
{
    /**
     * @OA\Get(
     *     path="/api/inventory/stocks",
     *     summary="Get current stock levels",
     *     description="Retrieve physical stock quantities per outlet for storable products.",
     *     tags={"Inventory - Stocks"},
     *     security={{"bearerAuth": {}}},
     *     @OA\Parameter(
     *         name="outlet_id",
     *         in="query",
     *         required=false,
     *         description="Filter by specific outlet UUID",
     *         @OA\Schema(type="string", format="uuid")
     *     ),
     *     @OA\Response(
     *         response="200",
     *         description="Successful stock listing",
     *         @OA\JsonContent(
     *             @OA\Property(property="message", type="string", example="Daftar stok berhasil diambil."),
     *             @OA\Property(property="data", type="array", @OA\Items(
     *                 @OA\Property(property="id", type="string", format="uuid"),
     *                 @OA\Property(property="outlet_id", type="string", format="uuid"),
     *                 @OA\Property(property="item_id", type="string", format="uuid"),
     *                 @OA\Property(property="item_name", type="string"),
     *                 @OA\Property(property="variant_name", type="string", nullable=true),
     *                 @OA\Property(property="quantity", type="number", format="float")
     *             ))
     *         )
     *     )
     * )
     */
    public function index(Request $request)
    {
        $user = auth()->user();
        $tenantId = $user->tenant_id;
        $outletId = $request->query('outlet_id');
        
        // 1. Get all active items for this tenant
        $items = \App\Modules\MasterData\Models\Item::with(['variants'])
            ->where('tenant_id', $tenantId)
            ->where('is_active', true)
            ->get();

        // 2. Get stock records for the specific outlet (or all if null)
        $stockQuery = \App\Modules\Inventory\Models\Stock::where('tenant_id', $tenantId);
        if ($outletId && $outletId !== 'null' && $outletId !== 'undefined') {
            $stockQuery->where('outlet_id', $outletId);
        }
        
        $stocks = $stockQuery->get()->groupBy(function($s) {
            $variantPart = 'base';
            if ($s->item_variant_id) {
                $variantPart = $s->item_variant_id;
            }
            return $s->item_id . '_' . $variantPart;
        });

        // 3. Map items to include their stock levels
        $results = [];
        foreach ($items as $item) {
            // Always check for and include base stock (Produk Utama)
            $baseKey = $item->id . '_base';
            $baseStocks = $stocks->has($baseKey) ? $stocks->get($baseKey) : collect([]);

            // Show Produk Utama if there's base stock OR if the item has no variants at all
            if ($baseStocks->isNotEmpty() || $item->variants->isEmpty()) {
                $finalOutletId = $outletId;
                if (!$finalOutletId && $baseStocks->isNotEmpty()) {
                    $finalOutletId = $baseStocks->first()->outlet_id;
                }

                $finalQuantity = (float) $baseStocks->sum('quantity');

                $results[] = [
                    'id' => $baseStocks->isNotEmpty() ? $baseStocks->first()->id : null,
                    'outlet_id' => $finalOutletId,
                    'item_id' => $item->id,
                    'item_name' => $item->name,
                    'category_id' => $item->category_id,
                    'item_variant_id' => null, // This is Produk Utama
                    'variant_name' => null,
                    'item_sku' => $item->sku,
                    'rack_location' => $item->rack_location,
                    'selling_price' => $item->selling_price, // Normal selling price
                    'cost_price' => $item->cost_price,
                    'quantity' => $finalQuantity
                ];
            }

            // Also include variants if they exist
            if ($item->variants->isNotEmpty()) {
                foreach ($item->variants as $variant) {
                    $key = $item->id . '_' . $variant->id;
                    $relevantStocks = $stocks->has($key) ? $stocks->get($key) : collect([]);
                    
                    $finalSku = $item->sku;
                    if ($variant->sku) {
                        $finalSku = $variant->sku;
                    }

                    $finalOutletId = $outletId;
                    if (!$finalOutletId && $relevantStocks->isNotEmpty()) {
                        $finalOutletId = $relevantStocks->first()->outlet_id;
                    }

                    $finalQuantity = (float) $relevantStocks->sum('quantity');

                    $results[] = [
                        'id' => $relevantStocks->isNotEmpty() ? $relevantStocks->first()->id : null,
                        'outlet_id' => $finalOutletId,
                        'item_id' => $item->id,
                        'item_name' => $item->name,
                        'category_id' => $item->category_id,
                        'item_variant_id' => $variant->id,
                        'variant_name' => $variant->name,
                        'item_sku' => $finalSku,
                        'rack_location' => $item->rack_location,
                        'selling_price' => $variant->selling_price,
                        'cost_price' => $variant->cost_price ?? $item->cost_price,
                        'quantity' => $finalQuantity
                    ];
                }
            }
        }

        // Sort by name
        usort($results, function($a, $b) {
            $cmp = strcasecmp($a['item_name'], $b['item_name']);
            if ($cmp !== 0) return $cmp;
            return strcasecmp($a['variant_name'] ?? '', $b['variant_name'] ?? '');
        });


        $totalQty = array_sum(array_column($results, 'quantity'));
        \Illuminate\Support\Facades\Log::info("Stock Fetch complete", [
            'tenant_id' => $tenantId,
            'outlet_id' => $outletId,
            'results_count' => count($results),
            'total_quantity' => $totalQty
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Daftar stok berhasil diambil.',
            'data' => $results
        ]);
    }

    /**
     * @OA\Get(
     *     path="/api/inventory/stocks/history",
     *     summary="Get item stock history",
     *     description="Retrieve all stock movements for a specific item.",
     *     tags={"Inventory - Stocks"},
     *     security={{"bearerAuth": {}}},
     *     @OA\Parameter(
     *         name="item_id",
     *         in="query",
     *         required=false,
     *         @OA\Schema(type="string", format="uuid")
     *     ),
     *     @OA\Parameter(
     *         name="outlet_id",
     *         in="query",
     *         required=false,
     *         @OA\Schema(type="string", format="uuid")
     *     ),
     *     @OA\Parameter(
     *         name="item_variant_id",
     *         in="query",
     *         @OA\Schema(type="string", format="uuid")
     *     ),
     *     @OA\Response(
     *         response="200",
     *         description="Successful history listing",
     *         @OA\JsonContent(
     *             @OA\Property(property="data", type="array", @OA\Items(
     *                 @OA\Property(property="date", type="string", format="date-time"),
     *                 @OA\Property(property="quantity_change", type="number"),
     *                 @OA\Property(property="reference_type", type="string"),
     *                 @OA\Property(property="outlet_name", type="string")
     *             ))
     *         )
     *     )
     * )
     */
    public function history(Request $request)
    {
        $tenantId = auth()->user()->tenant_id;
        $itemId = $request->query('item_id');
        $outletId = $request->query('outlet_id');
        $variantId = $request->query('item_variant_id');
        $limit = $request->query('limit') ?? $request->query('per_page') ?? 20;

        $query = DB::table('stock_histories')
            ->join('outlets', 'stock_histories.outlet_id', '=', 'outlets.id')
            ->leftJoin('stock_inbounds', function ($join) {
                $join->on('stock_histories.reference_id', '=', 'stock_inbounds.id')
                     ->where('stock_histories.reference_type', '=', 'inbound');
            })
            ->leftJoin('suppliers', 'stock_inbounds.supplier_id', '=', 'suppliers.id')
            ->where('stock_histories.tenant_id', $tenantId)
            ->select([
                'stock_histories.id',
                'stock_histories.date',
                'stock_histories.quantity_change',
                'stock_histories.reference_type',
                'stock_histories.reference_id',
                'stock_histories.cost_price',
                'outlets.name as outlet_name',
                'suppliers.name as supplier_name'
            ])
            ->orderBy('stock_histories.date', 'desc');

        if ($itemId) {
            $query->where('stock_histories.item_id', $itemId);
        }

        if ($outletId) {
            $query->where('stock_histories.outlet_id', $outletId);
        }

        if ($request->has('item_variant_id')) {
            $query->where('stock_histories.item_variant_id', $request->query('item_variant_id'));
        }

        $history = $query->paginate($limit);

        return response()->json([
            'success' => true,
            'message' => 'Riwayat stok berhasil diambil.',
            'data' => $history->items(),
            'meta' => [
                'current_page' => $history->currentPage(),
                'last_page' => $history->lastPage(),
                'per_page' => $history->perPage(),
                'total' => $history->total(),
            ]
        ]);
    }

    /**
     * @OA\Get(
     *     path="/api/inventory/stocks/bulk-history",
     *     summary="Get bulk item stock history",
     *     description="Retrieve top movements for all items in an outlet to support offline caching.",
     *     tags={"Inventory - Stocks"},
     *     security={{"bearerAuth": {}}},
     *     @OA\Parameter(name="outlet_id", in="query", required=true, @OA\Schema(type="string", format="uuid")),
     *     @OA\Parameter(name="limit_per_item", in="query", @OA\Schema(type="integer", default=10)),
     *     @OA\Response(response="200", description="Successful"),
     *     @OA\Response(response="400", description="Invalid input")
     * )
     */
    public function bulkHistory(Request $request)
    {
        $tenantId = auth()->user()->tenant_id;
        $outletId = $request->query('outlet_id');
        $limitPerItem = (int)($request->query('limit_per_item') ?? 10);

        if (!$outletId) {
            return response()->json(['success' => false, 'message' => 'outlet_id is required'], 400);
        }

        // Fetch history grouped by item_id
        // For performance, we limit the total records we look at first
        $history = DB::table('stock_histories')
            ->join('outlets', 'stock_histories.outlet_id', '=', 'outlets.id')
            ->leftJoin('stock_inbounds', function ($join) {
                $join->on('stock_histories.reference_id', '=', 'stock_inbounds.id')
                     ->where('stock_histories.reference_type', '=', 'inbound');
            })
            ->leftJoin('suppliers', 'stock_inbounds.supplier_id', '=', 'suppliers.id')
            ->where('stock_histories.tenant_id', $tenantId)
            ->where('stock_histories.outlet_id', $outletId)
            ->select([
                'stock_histories.id',
                'stock_histories.item_id',
                'stock_histories.item_variant_id',
                'stock_histories.date',
                'stock_histories.quantity_change',
                'stock_histories.reference_type',
                'stock_histories.reference_id',
                'stock_histories.cost_price',
                'outlets.name as outlet_name',
                'suppliers.name as supplier_name'
            ])
            ->orderBy('stock_histories.date', 'desc')
            ->limit(1000) // Look at last 1000 movements in outlet
            ->get();

        $grouped = $history->groupBy('item_id')->map(function ($items) use ($limitPerItem) {
            return $items->take($limitPerItem)->values();
        });

        return response()->json([
            'success' => true,
            'message' => 'Bulk history retrieved.',
            'data' => $grouped
        ]);
    }
}
