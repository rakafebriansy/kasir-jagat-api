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
        $pricelists = DB::table('pricelists')
            ->where('tenant_id', $tenantId)
            ->select(['id', 'name', 'is_active'])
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
            'items' => 'required|array',
            'items.*.item_id' => 'required|uuid|exists:items,id',
            'items.*.item_variant_id' => 'nullable|uuid|exists:item_variants,id',
            'items.*.price' => 'required|numeric|min:0'
        ]);

        try {
            DB::beginTransaction();
            foreach ($validated['items'] as $itemData) {
                PricelistItem::updateOrCreate(
                    [
                        'pricelist_id' => $pricelist->id,
                        'item_id' => $itemData['item_id'],
                        'item_variant_id' => $itemData['item_variant_id'] ?? null
                    ],
                    ['price' => $itemData['price']]
                );
            }
            DB::commit();

            return response()->json(['message' => 'Harga item berhasil diperbarui.']);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Pricelist Sync Error: ' . $e->getMessage(), ['exception' => $e]);
            return response()->json(['message' => 'Gagal memperbarui harga item: ' . $e->getMessage()], 500);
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
            'customer_ids' => 'required|array',
            'customer_ids.*' => 'required|uuid|exists:customers,id'
        ]);

        try {
            DB::table('customers')
                ->where('tenant_id', $tenantId)
                ->whereIn('id', $validated['customer_ids'])
                ->update(['pricelist_id' => $pricelist->id]);

            return response()->json(['message' => 'Daftar pelanggan berhasil diperbarui dengan skema harga ini.']);
        } catch (\Exception $e) {
            Log::error('Pricelist Customer Sync Error: ' . $e->getMessage(), ['exception' => $e]);
            return response()->json(['message' => 'Gagal memperbarui daftar pelanggan: ' . $e->getMessage()], 500);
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
}
