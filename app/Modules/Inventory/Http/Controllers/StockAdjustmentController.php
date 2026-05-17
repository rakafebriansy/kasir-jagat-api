<?php

namespace App\Modules\Inventory\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Inventory\Models\Stock;
use App\Modules\Inventory\Models\StockHistory;
use App\Modules\Inventory\Models\StockAdjustment;
use App\Modules\Inventory\Models\StockAdjustmentLine;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use OpenApi\Annotations as OA;

class StockAdjustmentController extends Controller
{
    /**
     * @OA\Post(
     *     path="/api/inventory/adjustments",
     *     summary="Create stock adjustment (Opname)",
     *     description="Process a new stock adjustment session to match system stock with physical count.",
     *     tags={"Inventory - Adjustments"},
     *     security={{"bearerAuth": {}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"outlet_id", "adjustment_date", "items"},
     *             @OA\Property(property="outlet_id", type="string", format="uuid"),
     *             @OA\Property(property="adjustment_date", type="string", format="date", example="2024-03-30"),
     *             @OA\Property(property="reason", type="string", example="Stock Opname Tahunan"),
     *             @OA\Property(property="notes", type="string", nullable=true),
     *             @OA\Property(property="items", type="array", @OA\Items(
     *                 @OA\Property(property="item_id", type="string", format="uuid"),
     *                 @OA\Property(property="item_variant_id", type="string", format="uuid", nullable=true),
     *                 @OA\Property(property="checked_quantity", type="number", format="float", example=50)
     *             ))
     *         )
     *     ),
     *     @OA\Response(
     *         response="201",
     *         description="Adjustment processed successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="message", type="string", example="Penyesuaian stok berhasil disimpan.")
     *         )
     *     )
     * )
     */
    public function store(Request $request)
    {
        $tenantId = auth()->user()->tenant_id;

        $validated = $request->validate([
            'outlet_id' => 'required|uuid|exists:outlets,id',
            'adjustment_date' => 'required|date',
            'reason' => 'nullable|string|max:255',
            'notes' => 'nullable|string',
            'tax_percentage' => 'nullable|numeric|min:0|max:100',
            'items' => 'required|array|min:1',
            'items.*.item_id' => 'required|uuid|exists:items,id',
            'items.*.item_variant_id' => 'nullable|uuid|exists:item_variants,id',
            'items.*.checked_quantity' => 'required|numeric|min:0',
            'items.*.cost_price' => 'nullable|numeric|min:0',
        ]);

        try {
            DB::beginTransaction();

            $adjustment = StockAdjustment::create([
                'tenant_id' => $tenantId,
                'outlet_id' => $validated['outlet_id'],
                'adjustment_date' => $validated['adjustment_date'],
                'reason' => $validated['reason'] ?? null,
                'notes' => $validated['notes'] ?? null,
            ]);

            $subtotal = 0;
            foreach ($validated['items'] as $itemData) {
                // Ensure item_variant_id is resolved to default variant if null
                $variantId = $itemData['item_variant_id'];

                // Resolve Default variant ID for the item (unified stock concept)
                $defaultVariant = \App\Modules\MasterData\Models\ItemVariant::where('item_id', $itemData['item_id'])
                    ->where('name', 'Default')
                    ->first();
                $effectiveVariantId = $defaultVariant ? $defaultVariant->id : $variantId;

                $itemModel = \App\Modules\MasterData\Models\Item::where('tenant_id', $tenantId)
                    ->find($itemData['item_id']);
                
                if (!$itemModel) {
                    throw new \Exception("Item tidak ditemukan atau Anda tidak memiliki akses.");
                }

                $variantModel = $effectiveVariantId 
                    ? \App\Modules\MasterData\Models\ItemVariant::where('item_id', $itemData['item_id'])->find($effectiveVariantId) 
                    : null;
                
                $itemName = $itemModel->name ?? 'Item';
                $variantName = $variantModel->name ?? null;

                // Find current stock using the Default variant ID
                $stock = Stock::firstOrNew([
                    'tenant_id' => $tenantId,
                    'outlet_id' => $validated['outlet_id'],
                    'item_id' => $itemData['item_id'],
                    'item_variant_id' => $effectiveVariantId,
                ]);

                // Fallback for transition: if a record exists for variant_id = null, migrate/use it
                if (!$stock->exists) {
                    $baseStock = Stock::where([
                        'tenant_id' => $tenantId,
                        'outlet_id' => $validated['outlet_id'],
                        'item_id' => $itemData['item_id'],
                        'item_variant_id' => null
                    ])->first();
                    
                    if ($baseStock) {
                        $stock = $baseStock;
                        $stock->item_variant_id = $effectiveVariantId;
                    }
                }

                $prevQuantity = $stock->exists ? $stock->quantity : 0;
                $checkedQuantity = $itemData['checked_quantity'];
                $variance = $checkedQuantity - $prevQuantity;
                $costPrice = $itemData['cost_price'] ?? 0;
                $lineSubtotal = $variance * $costPrice;

                // Create Adjustment Line
                StockAdjustmentLine::create([
                    'stock_adjustment_id' => $adjustment->id,
                    'item_id' => $itemData['item_id'],
                    'item_variant_id' => $effectiveVariantId,
                    'item_name' => $itemName,
                    'variant_name' => $variantName,
                    'prev_quantity' => $prevQuantity,
                    'checked_quantity' => $checkedQuantity,
                    'variance' => $variance,
                    'cost_price' => $costPrice,
                    'subtotal' => $lineSubtotal,
                ]);

                $subtotal += abs($lineSubtotal); // Using abs for net value of changes

                // Update Stock Balance
                $stock->quantity = $checkedQuantity;
                $stock->save();

                // Record History ONLY if variance exists
                if ($variance != 0) {
                    StockHistory::create([
                        'tenant_id' => $tenantId,
                        'outlet_id' => $validated['outlet_id'],
                        'item_id' => $itemData['item_id'],
                        'item_variant_id' => $effectiveVariantId,
                        'item_name' => $itemName,
                        'variant_name' => $variantName,
                        'quantity_change' => $variance,
                        'reference_type' => 'adjustment',
                        'reference_id' => $adjustment->id,
                        'cost_price' => $costPrice,
                        'date' => $validated['adjustment_date'],
                    ]);
                }
            }

            $taxPercentage = $validated['tax_percentage'] ?? 0;
            $taxAmount = $subtotal * ($taxPercentage / 100);
            $totalAmount = $subtotal + $taxAmount;

            $adjustment->update([
                'subtotal' => $subtotal,
                'tax_percentage' => $taxPercentage > 0 ? $taxPercentage : null,
                'tax_amount' => $taxAmount,
                'total_amount' => $totalAmount,
            ]);

            DB::commit();

            return response()->json([
                'message' => 'Penyesuaian stok berhasil disimpan.',
                'data' => $adjustment->load('lines')
            ], 201);

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Adjustment Processing Error: ' . $e->getMessage(), ['exception' => $e]);
            return response()->json(['message' => 'Gagal memproses penyesuaian: ' . $e->getMessage()], 500);
        }
    }
}
