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

        // 2. Validate and fallback outletId if it doesn't exist (protects against cached outdated UUIDs in frontend)
        if ($outletId && $outletId !== 'null' && $outletId !== 'undefined') {
            $outletExists = \App\Modules\Core\Models\Outlet::where('tenant_id', $tenantId)->where('id', $outletId)->exists();
            if (!$outletExists) {
                $firstOutlet = \App\Modules\Core\Models\Outlet::where('tenant_id', $tenantId)->first();
                $outletId = $firstOutlet ? $firstOutlet->id : null;
            }
        } else {
            $firstOutlet = \App\Modules\Core\Models\Outlet::where('tenant_id', $tenantId)->first();
            $outletId = $firstOutlet ? $firstOutlet->id : null;
        }

        // 3. Get stock records for the specific outlet (or all if null)
        $stockQuery = \App\Modules\Inventory\Models\Stock::where('tenant_id', $tenantId);
        if ($outletId) {
            $stockQuery->where('outlet_id', $outletId);
        }
        
        $stocks = $stockQuery->get()->groupBy(function($s) {
            return $s->item_id;
        });

        // 4. Map items to include their unified stock levels
        $results = [];
        foreach ($items as $item) {
            // Find or resolve the Default variant's ID
            $defaultVariant = $item->variants->where('name', 'Default')->first();
            $effectiveVariantId = $defaultVariant ? $defaultVariant->id : ($item->variants->first() ? $item->variants->first()->id : null);

            $finalQuantity = 0.0;
            $stockRecord = null;

            // In Unified Stock concept, sum all stock across all variants for this item
            if ($stocks->has($item->id)) {
                $itemStocks = $stocks->get($item->id);
                foreach ($itemStocks as $s) {
                    $finalQuantity += (float) $s->quantity;
                    if (!$stockRecord) {
                        $stockRecord = $s; // Keep the first record for metadata
                    }
                }
            }

            $finalOutletId = $outletId;
            if (!$finalOutletId && $stockRecord) {
                $finalOutletId = $stockRecord->outlet_id;
            }

            $results[] = [
                'id' => $stockRecord ? $stockRecord->id : null,
                'outlet_id' => $finalOutletId,
                'item_id' => $item->id,
                'item_name' => $item->name,
                'category_id' => $item->category_id,

                'variant_name' => null, // Display as main product (unified stock)
                'item_sku' => $item->sku,
                'rack_location' => $item->rack_location,
                'selling_price' => $item->selling_price,
                'cost_price' => $item->cost_price,
                'quantity' => $finalQuantity
            ];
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

        $limit = $request->query('limit') ?? $request->query('per_page') ?? 20;

        $query = DB::table('stock_histories')
            ->join('outlets', 'stock_histories.outlet_id', '=', 'outlets.id')
            ->leftJoin('stock_inbounds', function ($join) {
                $join->on('stock_histories.reference_id', '=', 'stock_inbounds.id')
                     ->where('stock_histories.reference_type', '=', 'inbound');
            })
            ->leftJoin('suppliers', 'stock_inbounds.supplier_id', '=', 'suppliers.id')
            ->leftJoin('stock_adjustments', function ($join) {
                $join->on('stock_histories.reference_id', '=', 'stock_adjustments.id')
                     ->where('stock_histories.reference_type', '=', 'adjustment');
            })
            ->where('stock_histories.tenant_id', $tenantId)
            ->select([
                'stock_histories.id',
                'stock_histories.date',
                'stock_histories.quantity_change',
                'stock_histories.reference_type',
                'stock_histories.reference_id',
                'stock_histories.cost_price',
                'outlets.name as outlet_name',
                'suppliers.name as supplier_name',
                'stock_adjustments.reason as adjustment_reason',
                'stock_adjustments.notes as adjustment_notes'
            ])
            ->orderBy('stock_histories.date', 'desc');

        if ($itemId) {
            $query->where('stock_histories.item_id', $itemId);
        }

        if ($outletId) {
            $query->where('stock_histories.outlet_id', $outletId);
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
            ->leftJoin('stock_adjustments', function ($join) {
                $join->on('stock_histories.reference_id', '=', 'stock_adjustments.id')
                     ->where('stock_histories.reference_type', '=', 'adjustment');
            })
            ->where('stock_histories.tenant_id', $tenantId)
            ->where('stock_histories.outlet_id', $outletId)
            ->select([
                'stock_histories.id',
                'stock_histories.item_id',

                'stock_histories.date',
                'stock_histories.quantity_change',
                'stock_histories.reference_type',
                'stock_histories.reference_id',
                'stock_histories.cost_price',
                'outlets.name as outlet_name',
                'suppliers.name as supplier_name',
                'stock_adjustments.reason as adjustment_reason',
                'stock_adjustments.notes as adjustment_notes'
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
