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
        $tenantId = auth()->user()->tenant_id;
        $outletId = $request->query('outlet_id');

        $query = DB::table('stocks')
            ->join('items', 'stocks.item_id', '=', 'items.id')
            ->leftJoin('item_variants', 'stocks.item_variant_id', '=', 'item_variants.id')
            ->join('outlets', 'stocks.outlet_id', '=', 'outlets.id')
            ->where('stocks.tenant_id', $tenantId)
            ->select([
                'stocks.id',
                'stocks.outlet_id',
                'outlets.name as outlet_name',
                'stocks.item_id',
                'items.name as item_name',
                'stocks.item_variant_id',
                'item_variants.name as variant_name',
                'stocks.quantity'
            ]);

        if ($outletId) {
            $query->where('stocks.outlet_id', $outletId);
        }

        $stocks = $query->get();

        return response()->json([
            'message' => 'Daftar stok berhasil diambil.',
            'data' => $stocks
        ]);
    }

    /**
     * @OA\Get(
     *     path="/api/inventory/stocks/{item_id}/history",
     *     summary="Get item stock history",
     *     description="Retrieve all stock movements for a specific item.",
     *     tags={"Inventory - Stocks"},
     *     security={{"bearerAuth": {}}},
     *     @OA\Parameter(
     *         name="item_id",
     *         in="path",
     *         required=true,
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
    public function history(Request $request, $itemId)
    {
        $tenantId = auth()->user()->tenant_id;
        $variantId = $request->query('item_variant_id');

        $query = DB::table('stock_histories')
            ->join('outlets', 'stock_histories.outlet_id', '=', 'outlets.id')
            ->where('stock_histories.tenant_id', $tenantId)
            ->where('stock_histories.item_id', $itemId)
            ->select([
                'stock_histories.id',
                'stock_histories.date',
                'stock_histories.quantity_change',
                'stock_histories.reference_type',
                'stock_histories.reference_id',
                'outlets.name as outlet_name'
            ])
            ->orderBy('stock_histories.date', 'desc');

        if ($variantId) {
            $query->where('stock_histories.item_variant_id', $variantId);
        }

        $history = $query->get();

        return response()->json([
            'message' => 'Riwayat stok berhasil diambil.',
            'data' => $history
        ]);
    }
}
