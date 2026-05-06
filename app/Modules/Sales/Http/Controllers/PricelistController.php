<?php

namespace App\Modules\Sales\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Sales\Models\Pricelist;
use App\Modules\Sales\Models\PricelistItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use OpenApi\Annotations as OA;

class PricelistController extends Controller
{
    /**
     * @OA\Get(
     *     path="/api/sales/pricelists",
     *     summary="List all pricelists",
     *     tags={"Sales - Pricelist"},
     *     security={{"bearerAuth": {}}},
     *     @OA\Response(
     *         response="200",
     *         description="Successful",
     *         @OA\JsonContent(
     *             @OA\Property(property="message", type="string", example="Daftar pricelist berhasil diambil."),
     *             @OA\Property(property="data", type="array", @OA\Items(ref="#/components/schemas/Pricelist"))
     *         )
     *     )
     * )
     */
    public function index()
    {
        $tenantId = auth()->user()->tenant_id;
        $pricelists = Pricelist::where('tenant_id', $tenantId)
            ->with(['items.item', 'items.variant', 'customers'])
            ->orderBy('name', 'asc')
            ->get();

        return response()->json([
            'message' => 'Daftar pricelist berhasil diambil.',
            'data' => $pricelists
        ]);
    }

    /**
     * @OA\Get(
     *     path="/api/sales/pricelists/{id}",
     *     summary="Get pricelist detail",
     *     tags={"Sales - Pricelist"},
     *     security={{"bearerAuth": {}}},
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="string", format="uuid")),
     *     @OA\Response(
     *         response="200",
     *         description="Successful",
     *         @OA\JsonContent(
     *             @OA\Property(property="message", type="string", example="Detail pricelist berhasil diambil."),
     *             @OA\Property(property="data", ref="#/components/schemas/Pricelist")
     *         )
     *     )
     * )
     */
    public function show($id)
    {
        $tenantId = auth()->user()->tenant_id;
        $pricelist = Pricelist::where('tenant_id', $tenantId)
            ->with(['items.item', 'items.variant', 'customers'])
            ->findOrFail($id);

        return response()->json([
            'message' => 'Detail pricelist berhasil diambil.',
            'data' => $pricelist
        ]);
    }

    /**
     * @OA\Post(
     *     path="/api/sales/pricelists",
     *     summary="Create a new pricelist",
     *     tags={"Sales - Pricelist"},
     *     security={{"bearerAuth": {}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"name"},
     *             @OA\Property(property="name", type="string", example="Reseller Tier 1"),
     *             @OA\Property(property="is_active", type="boolean", example=true)
     *         )
     *     ),
     *     @OA\Response(
     *         response="201",
     *         description="Created",
     *         @OA\JsonContent(
     *             @OA\Property(property="message", type="string", example="Pricelist berhasil dibuat.")
     *         )
     *     )
     * )
     */
    public function store(Request $request)
    {
        $tenantId = auth()->user()->tenant_id;
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'is_active' => 'boolean'
        ]);

        try {
            $pricelist = Pricelist::create([
                'tenant_id' => $tenantId,
                'name' => $validated['name'],
                'is_active' => $validated['is_active'] ?? true
            ]);

            return response()->json([
                'message' => 'Pricelist berhasil dibuat.',
                'data' => $pricelist
            ], 201);
        } catch (\Exception $e) {
            Log::error('Pricelist Creation Error: ' . $e->getMessage(), ['exception' => $e]);
            return response()->json(['message' => 'Gagal membuat pricelist: ' . $e->getMessage()], 500);
        }
    }

    /**
     * @OA\Post(
     *     path="/api/sales/pricelists/{id}/items",
     *     summary="Add or update items in pricelist",
     *     tags={"Sales - Pricelist"},
     *     security={{"bearerAuth": {}}},
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="string", format="uuid")),
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"items"},
     *             @OA\Property(property="items", type="array", @OA\Items(
     *                 @OA\Property(property="item_id", type="string", format="uuid"),
     *                 @OA\Property(property="item_variant_id", type="string", format="uuid", nullable=true),
     *                 @OA\Property(property="price", type="number", format="float", example=15000)
     *             ))
     *         )
     *     ),
     *     @OA\Response(
     *         response="200",
     *         description="Updated"
     *     )
     * )
     */
    public function syncItems(Request $request, $id)
    {
        $tenantId = auth()->user()->tenant_id;
        $pricelist = Pricelist::where('tenant_id', $tenantId)->findOrFail($id);

        $validated = $request->validate([
            'items' => 'present|array',
            'items.*.item_id' => 'required|uuid|exists:items,id',
            'items.*.item_variant_id' => 'nullable|uuid|exists:item_variants,id',
            'items.*.price' => 'required|numeric|min:0'
        ]);

        // Ensure uniqueness in the request payload (item_id + item_variant_id)
        $uniqueCheck = collect($validated['items'])->map(function ($item) {
            return $item['item_id'] . '-' . ($item['item_variant_id'] ?? 'null');
        });

        if ($uniqueCheck->duplicates()->isNotEmpty()) {
            return response()->json(['message' => 'Terdapat item duplikat dalam daftar.'], 422);
        }

        try {
            DB::beginTransaction();

            // Overwrite approach: Delete all current items and re-insert
            // This ensures Create, Update, and Delete are handled in one go (Source of Truth is the Request)
            $pricelist->items()->delete();

            foreach ($validated['items'] as $itemData) {
                $pricelist->items()->create([
                    'item_id' => $itemData['item_id'],
                    'item_variant_id' => $itemData['item_variant_id'] ?? null,
                    'price' => $itemData['price']
                ]);
            }

            DB::commit();

            return response()->json(['message' => 'Daftar harga item berhasil disinkronkan.']);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Pricelist Sync Error: ' . $e->getMessage(), ['exception' => $e]);
            return response()->json(['message' => 'Gagal menyinkronkan harga item: ' . $e->getMessage()], 500);
        }
    }

    /**
     * @OA\Post(
     *     path="/api/sales/pricelists/{id}/customers",
     *     summary="Assign customers to a pricelist",
     *     tags={"Sales - Pricelist"},
     *     security={{"bearerAuth": {}}},
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="string", format="uuid")),
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"customer_ids"},
     *             @OA\Property(property="customer_ids", type="array", @OA\Items(type="string", format="uuid"))
     *         )
     *     ),
     *     @OA\Response(response="200", description="Success")
     * )
     */
    public function syncCustomers(Request $request, $id)
    {
        $tenantId = auth()->user()->tenant_id;
        $pricelist = Pricelist::where('tenant_id', $tenantId)->findOrFail($id);

        $validated = $request->validate([
            'customer_ids' => 'present|array',
            'customer_ids.*' => 'required|uuid|exists:customers,id'
        ]);

        // Ensure uniqueness in request
        $customerIds = array_unique($validated['customer_ids']);

        try {
            DB::beginTransaction();

            // Overwrite approach: 
            // 1. Reset all customers currently assigned to THIS pricelist
            DB::table('customers')
                ->where('tenant_id', $tenantId)
                ->where('pricelist_id', $pricelist->id)
                ->update(['pricelist_id' => null]);

            // 2. Assign the new list of customers
            if (!empty($customerIds)) {
                DB::table('customers')
                    ->where('tenant_id', $tenantId)
                    ->whereIn('id', $customerIds)
                    ->update(['pricelist_id' => $pricelist->id]);
            }

            DB::commit();

            return response()->json(['message' => 'Daftar pelanggan berhasil disinkronkan.']);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Pricelist Customer Sync Error: ' . $e->getMessage(), ['exception' => $e]);
            return response()->json(['message' => 'Gagal menyinkronkan daftar pelanggan: ' . $e->getMessage()], 500);
        }
    }

    /**
     * @OA\Put(
     *     path="/api/sales/pricelists/{id}",
     *     summary="Update pricelist",
     *     tags={"Sales - Pricelist"},
     *     security={{"bearerAuth": {}}},
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="string", format="uuid")),
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             @OA\Property(property="name", type="string", example="Reseller Tier 1 Updated"),
     *             @OA\Property(property="is_active", type="boolean", example=true)
     *         )
     *     ),
     *     @OA\Response(response="200", description="Success")
     * )
     */
    public function update(Request $request, $id)
    {
        $tenantId = auth()->user()->tenant_id;
        $pricelist = Pricelist::where('tenant_id', $tenantId)->findOrFail($id);

        $validated = $request->validate([
            'name' => 'sometimes|required|string|max:255',
            'is_active' => 'sometimes|boolean'
        ]);

        $pricelist->update($validated);

        return response()->json([
            'message' => 'Pricelist berhasil diperbarui.',
            'data' => $pricelist
        ]);
    }

    /**
     * @OA\Delete(
     *     path="/api/sales/pricelists/{id}",
     *     summary="Delete pricelist",
     *     tags={"Sales - Pricelist"},
     *     security={{"bearerAuth": {}}},
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="string", format="uuid")),
     *     @OA\Response(response="200", description="Success")
     * )
     */
    public function destroy($id)
    {
        $tenantId = auth()->user()->tenant_id;
        $pricelist = Pricelist::where('tenant_id', $tenantId)->findOrFail($id);

        try {
            DB::beginTransaction();
            // Reset customers pricelist_id
            DB::table('customers')
                ->where('tenant_id', $tenantId)
                ->where('pricelist_id', $pricelist->id)
                ->update(['pricelist_id' => null]);

            // Delete items (if not using cascade delete in DB)
            $pricelist->items()->delete();
            
            $pricelist->delete();
            DB::commit();

            return response()->json(['message' => 'Pricelist berhasil dihapus.']);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Pricelist Deletion Error: ' . $e->getMessage(), ['exception' => $e]);
            return response()->json(['message' => 'Gagal menghapus pricelist: ' . $e->getMessage()], 500);
        }
    }

    /**
     * @OA\Get(
     *     path="/api/sales/pricelists/{id}/prices",
     *     summary="Get item prices for a specific pricelist",
     *     tags={"Sales - Pricelist"},
     *     security={{"bearerAuth": {}}},
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="string", format="uuid")),
     *     @OA\Response(response="200", description="Successful")
     * )
     */
    public function getItemPrices($id)
    {
        $tenantId = auth()->user()->tenant_id;
        $pricelist = Pricelist::where('tenant_id', $tenantId)->findOrFail($id);

        $items = $pricelist->items()->with(['item', 'variant'])->get();

        $prices = $items->map(function ($pi) {
            return [
                'item_id' => $pi->item_id,
                'item_variant_id' => $pi->item_variant_id,
                'item_name' => $pi->item?->name,
                'variant_name' => $pi->variant?->name,
                'price' => $pi->price,
            ];
        });

        return response()->json([
            'message' => 'Harga item berhasil diambil.',
            'data' => $prices,
        ]);
    }
}
