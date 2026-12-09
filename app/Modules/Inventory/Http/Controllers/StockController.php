<?php

namespace App\Modules\Inventory\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Core\Models\Outlet;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use OpenApi\Annotations as OA;

class StockController extends Controller
{
    private const HISTORY_CURSOR_OVERLAP_SECONDS = 300;

    private const HISTORY_CURSOR_MAX_DIGITS = 10;

    private const HISTORY_DELTA_INDEX = 'idx_history_outlet_created';

    private const MYSQL_UNKNOWN_KEY_ERROR = 1176;

    /**
     * @OA\Get(
     *     path="/api/inventory/stocks",
     *     summary="Get current stock levels",
     *     description="Retrieve physical stock quantities per outlet for storable products.",
     *     tags={"Inventory - Stocks"},
     *     security={{"bearerAuth": {}}},
     *
     *     @OA\Parameter(
     *         name="outlet_id",
     *         in="query",
     *         required=false,
     *         description="Filter by specific outlet UUID",
     *
     *         @OA\Schema(type="string", format="uuid")
     *     ),
     *
     *     @OA\Response(
     *         response="200",
     *         description="Successful stock listing",
     *
     *         @OA\JsonContent(
     *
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

        // 1. Validate and fallback outletId if it doesn't exist (protects against cached outdated UUIDs in frontend)
        if ($outletId && $outletId !== 'null' && $outletId !== 'undefined') {
            $outletExists = Outlet::where('tenant_id', $tenantId)->where('id', $outletId)->exists();
            if (! $outletExists) {
                $firstOutlet = Outlet::where('tenant_id', $tenantId)->first();
                $outletId = $firstOutlet ? $firstOutlet->id : null;
            }
        } else {
            $firstOutlet = Outlet::where('tenant_id', $tenantId)->first();
            $outletId = $firstOutlet ? $firstOutlet->id : null;
        }

        // 2. Fetch all active items and their aggregated stock via single JOIN
        $query = DB::table('items')
            ->leftJoin('stocks', function ($join) use ($tenantId, $outletId) {
                $join->on('items.id', '=', 'stocks.item_id')
                    ->where('stocks.tenant_id', '=', $tenantId);
                if ($outletId) {
                    $join->where('stocks.outlet_id', '=', $outletId);
                }
            })
            ->where('items.tenant_id', $tenantId)
            ->where('items.is_active', true)
            ->select([
                DB::raw('MAX(stocks.id) as stock_id'),
                DB::raw('MAX(stocks.outlet_id) as stock_outlet_id'),
                'items.id as item_id',
                'items.name as item_name',
                'items.category_id',
                'items.sku as item_sku',
                'items.rack_location',
                'items.selling_price',
                'items.cost_price',
                DB::raw('COALESCE(SUM(stocks.quantity), 0) as quantity'),
            ])
            ->groupBy(
                'items.id',
                'items.name',
                'items.category_id',
                'items.sku',
                'items.rack_location',
                'items.selling_price',
                'items.cost_price'
            )
            ->orderBy('items.name');

        $aggregatedStocks = $query->get();

        // 3. Map to exactly the same structure as before
        $results = [];
        foreach ($aggregatedStocks as $row) {
            $finalOutletId = $outletId ?: $row->stock_outlet_id;

            $results[] = [
                'id' => $row->stock_id,
                'outlet_id' => $finalOutletId,
                'item_id' => $row->item_id,
                'item_name' => $row->item_name,
                'category_id' => $row->category_id,
                'variant_name' => null, // Display as main product (unified stock)
                'item_sku' => $row->item_sku,
                'rack_location' => $row->rack_location,
                'selling_price' => (float) $row->selling_price,
                'cost_price' => (float) $row->cost_price,
                'quantity' => (float) $row->quantity,
            ];
        }

        return response()->json([
            'success' => true,
            'message' => 'Daftar stok berhasil diambil.',
            'data' => $results,
        ]);
    }

    /**
     * @OA\Get(
     *     path="/api/inventory/stocks/history",
     *     summary="Get item stock history",
     *     description="Retrieve all stock movements for a specific item.",
     *     tags={"Inventory - Stocks"},
     *     security={{"bearerAuth": {}}},
     *
     *     @OA\Parameter(
     *         name="item_id",
     *         in="query",
     *         required=false,
     *
     *         @OA\Schema(type="string", format="uuid")
     *     ),
     *
     *     @OA\Parameter(
     *         name="outlet_id",
     *         in="query",
     *         required=false,
     *
     *         @OA\Schema(type="string", format="uuid")
     *     ),
     *
     *     @OA\Response(
     *         response="200",
     *         description="Successful history listing",
     *
     *         @OA\JsonContent(
     *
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
                'stock_adjustments.notes as adjustment_notes',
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
            ],
        ]);
    }

    /**
     * @OA\Get(
     *     path="/api/inventory/stocks/bulk-history",
     *     summary="Get bulk item stock history",
     *     description="Retrieve top movements for all items in an outlet to support offline caching.",
     *     tags={"Inventory - Stocks"},
     *     security={{"bearerAuth": {}}},
     *
     *     @OA\Parameter(name="outlet_id", in="query", required=true, @OA\Schema(type="string", format="uuid")),
     *     @OA\Parameter(name="limit_per_item", in="query", @OA\Schema(type="integer", default=10)),
     *     @OA\Parameter(name="since", in="query", required=false, @OA\Schema(type="integer")),
     *
     *     @OA\Response(response="200", description="Successful"),
     *     @OA\Response(response="400", description="Invalid input")
     * )
     */
    public function bulkHistory(Request $request)
    {
        $nextSince = now()->getTimestamp() - self::HISTORY_CURSOR_OVERLAP_SECONDS;
        $tenantId = auth()->user()->tenant_id;
        $outletId = $request->query('outlet_id');
        $limitPerItem = (int) ($request->query('limit_per_item') ?? 10);

        if (! $outletId) {
            return response()->json(['success' => false, 'message' => 'outlet_id is required'], 400);
        }

        $since = $this->parseHistoryCursor($request->query('since'));

        $useIndexHint = $since !== null && DB::getDriverName() === 'mysql';

        try {
            $history = $this->fetchBulkHistory($tenantId, $outletId, $since, $limitPerItem, $useIndexHint);
        } catch (QueryException $exception) {
            // The delta index ships in a migration; if the code is deployed before it runs,
            // fall back to the optimizer's choice instead of failing every delta sync.
            if (! $useIndexHint || ($exception->errorInfo[1] ?? null) !== self::MYSQL_UNKNOWN_KEY_ERROR) {
                throw $exception;
            }

            Log::warning('Stock history delta index is missing; run pending migrations.', [
                'index' => self::HISTORY_DELTA_INDEX,
            ]);
            $history = $this->fetchBulkHistory($tenantId, $outletId, $since, $limitPerItem, false);
        }

        $grouped = $history->groupBy('item_id')->map(fn ($items) => $items->values());

        return response()->json([
            'success' => true,
            'message' => 'Bulk history retrieved.',
            'data' => $grouped,
            'meta' => [
                'mode' => $since === null ? 'full' : 'delta',
                'next_since' => $nextSince,
            ],
        ]);
    }

    private function fetchBulkHistory(mixed $tenantId, mixed $outletId, ?Carbon $since, int $limitPerItem, bool $useIndexHint): Collection
    {
        $subquery = DB::table('stock_histories')
            ->when(
                $useIndexHint,
                fn ($query) => $query->from(DB::raw('`stock_histories` force index ('.self::HISTORY_DELTA_INDEX.')'))
            )
            ->where('tenant_id', $tenantId)
            ->where('outlet_id', $outletId)
            ->when($since !== null, fn ($query) => $query->where('created_at', '>=', $since))
            ->select([
                'id', 'item_id', 'outlet_id', 'date', 'quantity_change',
                'reference_type', 'reference_id', 'cost_price',
                DB::raw('ROW_NUMBER() OVER (PARTITION BY item_id ORDER BY date DESC, id DESC) as rn'),
            ]);

        return DB::query()->fromSub($subquery, 'ranked')
            ->where('rn', '<=', $limitPerItem)
            ->join('outlets', 'ranked.outlet_id', '=', 'outlets.id')
            ->leftJoin('stock_inbounds', function ($join) {
                $join->on('ranked.reference_id', '=', 'stock_inbounds.id')
                    ->where('ranked.reference_type', '=', 'inbound');
            })
            ->leftJoin('suppliers', 'stock_inbounds.supplier_id', '=', 'suppliers.id')
            ->leftJoin('stock_adjustments', function ($join) {
                $join->on('ranked.reference_id', '=', 'stock_adjustments.id')
                    ->where('ranked.reference_type', '=', 'adjustment');
            })
            ->select([
                'ranked.id',
                'ranked.item_id',
                'ranked.date',
                'ranked.quantity_change',
                'ranked.reference_type',
                'ranked.reference_id',
                'ranked.cost_price',
                'outlets.name as outlet_name',
                'suppliers.name as supplier_name',
                'stock_adjustments.reason as adjustment_reason',
                'stock_adjustments.notes as adjustment_notes',
            ])
            ->orderBy('ranked.date', 'desc')
            ->orderBy('ranked.id', 'desc')
            ->get();
    }

    private function parseHistoryCursor(mixed $value): ?Carbon
    {
        if (! is_string($value) || ! ctype_digit($value) || strlen($value) > self::HISTORY_CURSOR_MAX_DIGITS) {
            return null;
        }

        return Carbon::createFromTimestamp((int) $value, config('app.timezone'));
    }
}
