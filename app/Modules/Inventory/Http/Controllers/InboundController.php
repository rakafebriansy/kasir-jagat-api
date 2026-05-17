<?php

namespace App\Modules\Inventory\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Inventory\Models\Stock;
use App\Modules\Inventory\Models\StockHistory;
use App\Modules\Inventory\Models\StockInbound;
use App\Modules\Inventory\Models\StockInboundLine;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use OpenApi\Annotations as OA;

class InboundController extends Controller
{
    /**
     * @OA\Post(
     *     path="/api/inventory/inbounds",
     *     summary="Create stock inbound",
     *     description="Process a new goods receiving (kulakan) to increase stock levels.",
     *     tags={"Inventory - Inbounds"},
     *     security={{"bearerAuth": {}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"outlet_id", "reference_number", "inbound_date", "items"},
     *             @OA\Property(property="outlet_id", type="string", format="uuid"),
     *             @OA\Property(property="supplier_id", type="string", format="uuid", nullable=true),
     *             @OA\Property(property="reference_number", type="string", example="INV/2024/001"),
     *             @OA\Property(property="inbound_date", type="string", format="date", example="2024-03-30"),
     *             @OA\Property(property="notes", type="string", nullable=true),
     *             @OA\Property(property="items", type="array", @OA\Items(
     *                 @OA\Property(property="item_id", type="string", format="uuid"),
     *                 @OA\Property(property="item_variant_id", type="string", format="uuid", nullable=true),
     *                 @OA\Property(property="quantity", type="number", format="float", example=10),
     *                 @OA\Property(property="cost_price", type="number", format="float", example=15000)
     *             ))
     *         )
     *     ),
     *     @OA\Response(
     *         response="201",
     *         description="Inbound processed successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="message", type="string", example="Penerimaan barang berhasil diproses.")
     *         )
     *     )
     * )
     */
    public function store(Request $request)
    {
        $tenantId = auth()->user()->tenant_id;

        $validated = $request->validate([
            'outlet_id' => 'required|uuid|exists:outlets,id',
            'supplier_id' => 'required|uuid|exists:suppliers,id',
            'reference_number' => 'required|string|max:50',
            'inbound_date' => 'required|date',
            'notes' => 'nullable|string',
            'tax_percentage' => 'nullable|numeric|min:0|max:100',
            'items' => 'required|array|min:1',
            'items.*.item_id' => 'required|uuid|exists:items,id',
            'items.*.item_variant_id' => 'nullable|uuid|exists:item_variants,id',
            'items.*.quantity' => 'required|numeric|gt:0',
            'items.*.cost_price' => 'nullable|numeric|min:0',
            'amount_paid' => 'nullable|numeric|min:0',
            'is_debt' => 'nullable|boolean',
        ]);

        try {
            DB::beginTransaction();

            $subtotal = 0;
            foreach ($validated['items'] as $itemData) {
                $subtotal += ($itemData['quantity'] * ($itemData['cost_price'] ?? 0));
            }

            $taxPercentage = $validated['tax_percentage'] ?? 0;
            $taxAmount = $subtotal * ($taxPercentage / 100);
            $totalAmount = $subtotal + $taxAmount;

            // 1. Create Inbound Header
            $inbound = StockInbound::create([
                'tenant_id' => $tenantId,
                'outlet_id' => $validated['outlet_id'],
                'supplier_id' => $validated['supplier_id'] ?? null,
                'reference_number' => $validated['reference_number'],
                'inbound_date' => $validated['inbound_date'],
                'notes' => $validated['notes'] ?? null,
                'subtotal' => $subtotal,
                'tax_percentage' => $taxPercentage > 0 ? $taxPercentage : null,
                'tax_amount' => $taxAmount,
                'total_amount' => $totalAmount,
            ]);

            foreach ($validated['items'] as $itemData) {
                // Ensure item_variant_id is resolved to default variant if null
                $variantId = $itemData['item_variant_id'];

                // Resolve Default variant ID for the item (unified stock concept)
                $defaultVariant = \App\Modules\MasterData\Models\ItemVariant::where('item_id', $itemData['item_id'])
                    ->where('name', 'Default')
                    ->first();
                $effectiveVariantId = $defaultVariant ? $defaultVariant->id : $variantId;

                $itemModel = \App\Modules\MasterData\Models\Item::find($itemData['item_id']);
                $variantModel = $effectiveVariantId ? \App\Modules\MasterData\Models\ItemVariant::find($effectiveVariantId) : null;
                $itemName = $itemModel->name ?? 'Item';
                $variantName = $variantModel->name ?? null;

                // 2. Create Inbound Line
                StockInboundLine::create([
                    'stock_inbound_id' => $inbound->id,
                    'item_id' => $itemData['item_id'],
                    'item_variant_id' => $effectiveVariantId,
                    'item_name' => $itemName,
                    'variant_name' => $variantName,
                    'quantity' => $itemData['quantity'],
                    'cost_price' => $itemData['cost_price'] ?? null,
                ]);

                // 3. Update/Create Stock Balance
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

                $stock->quantity += $itemData['quantity'];
                $stock->save();

                // 4. Record History
                StockHistory::create([
                    'tenant_id' => $tenantId,
                    'outlet_id' => $validated['outlet_id'],
                    'item_id' => $itemData['item_id'],
                    'item_variant_id' => $effectiveVariantId,
                    'item_name' => $itemName,
                    'variant_name' => $variantName,
                    'quantity_change' => $itemData['quantity'],
                    'reference_type' => 'inbound',
                    'reference_id' => $inbound->id,
                    'cost_price' => $itemData['cost_price'] ?? null,
                    'date' => $validated['inbound_date'],
                ]);
            }

            // [NEW] Record debt if supplier is present, there's a remaining balance, and is_debt is true
            $amountPaid = (float) ($validated['amount_paid'] ?? 0);
            $totalAmount = (float) $totalAmount;
            
            if ($totalAmount > $amountPaid && ($validated['is_debt'] ?? false)) {
                \App\Modules\Report\Services\ReportService::recordInboundDebt($inbound, $totalAmount, $amountPaid);
            }

            DB::commit();

            return response()->json([
                'message' => 'Penerimaan barang berhasil diproses.',
                'data' => $inbound->load('lines')
            ], 201);

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Inbound Processing Error: ' . $e->getMessage(), ['exception' => $e]);
            return response()->json([
                'message' => 'Gagal memproses penerimaan barang: ' . $e->getMessage()
            ], 500);
        }
    }
}
