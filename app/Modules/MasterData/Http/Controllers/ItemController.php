<?php

namespace App\Modules\MasterData\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\MasterData\Models\Item;
use App\Modules\MasterData\Models\ItemVariant;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class ItemController extends Controller
{
    /**
     * @OA\Get(
     *     path="/api/master-data/items",
     *     summary="List all items",
     *     description="Get a list of all items with their primary variant and category information.",
     *     tags={"Master Data - Items"},
     *     security={{"bearerAuth":{}}},
     *     @OA\Response(
     *         response=200,
     *         description="Successful operation",
     *         @OA\JsonContent(
     *             @OA\Property(property="message", type="string", example="Data item berhasil diambil."),
     *             @OA\Property(
     *                  property="data",
     *                  type="array",
     *                  @OA\Items(
     *                      type="object",
     *                      @OA\Property(property="id", type="string", format="uuid", example="123e4567-e89b-12d3..."),
     *                      @OA\Property(property="name", type="string", example="Minyak Goreng Bimoli"),
     *                      @OA\Property(property="sku", type="string", example="SKU-001"),
     *                      @OA\Property(property="cost_price", type="number", example=30000),
     *                      @OA\Property(property="selling_price", type="number", example=35000),
     *                      @OA\Property(property="category_id", type="string", format="uuid"),
     *                      @OA\Property(property="uom_id", type="string", format="uuid"),
     *                      @OA\Property(property="category_name", type="string", example="Sembako"),
     *                      @OA\Property(property="attributes", type="object"),
     *                      @OA\Property(property="is_active", type="boolean", example=true)
     *                  )
     *             )
     *         )
     *     )
     * )
     */
    public function index()
    {
        try {
            $tenantId = auth()->user()->tenant_id;

            $items = DB::table('items')
                ->leftJoin('categories', 'items.category_id', '=', 'categories.id')
                ->where('items.tenant_id', $tenantId)
                ->select([
                    'items.id',
                    'items.name',
                    'items.sku',
                    'items.cost_price',
                    'items.selling_price',
                    'items.category_id',
                    'items.uom_id',
                    'items.description',
                    'items.attributes',
                    'categories.name as category_name',
                    'items.is_active'
                ])
                ->orderBy('items.name', 'asc')
                ->get();

            if ($items->isEmpty()) {
                return response()->json([
                    'message' => 'Data item berhasil diambil.',
                    'data' => []
                ]);
            }

            $itemIds = $items->pluck('id');

            $variants = DB::table('item_variants')
                ->leftJoin('uoms', 'item_variants.uom_id', '=', 'uoms.id')
                ->whereIn('item_variants.item_id', $itemIds)
                ->select([
                    'item_variants.id',
                    'item_variants.item_id',
                    'item_variants.sku',
                    'item_variants.name as variant_name',
                    'item_variants.cost_price',
                    'item_variants.selling_price',
                    'uoms.name as uom_name',
                    'item_variants.is_active'
                ])
                ->get()
                ->groupBy('item_id');

            foreach ($items as $item) {
                $item->variants = $variants->get($item->id, []);
                
                if (is_string($item->attributes)) {
                    $decoded = json_decode($item->attributes, true);
                    
                    $item->attributes = empty($decoded) ? (object)[] : $decoded;
                }
            }

            return response()->json([
                'success' => true,
                'message' => 'Data item berhasil diambil.',
                'data' => $items
            ]);
        } catch (\Exception $e) {
            Log::error('Index Item Error: ' . $e->getMessage(), ['exception' => $e]);
            return response()->json(['message' => 'Gagal mengambil data item: ' . $e->getMessage()], 500);
        }
    }

    /**
     * @OA\Post(
     *     path="/api/master-data/items",
     *     summary="Create a new item",
     *     description="Create a new item along with its base variant.",
     *     tags={"Master Data - Items"},
     *     security={{"bearerAuth":{}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"name", "uom_id", "sku", "cost_price", "selling_price"},
     *             @OA\Property(property="name", type="string", example="Kopi Susu Gula Aren"),
     *             @OA\Property(property="category_id", type="string", format="uuid", nullable=true),
     *             @OA\Property(property="description", type="string"),
     *             @OA\Property(property="uom_id", type="string", format="uuid"),
     *             @OA\Property(property="sku", type="string", example="KSGA-001"),
     *             @OA\Property(property="cost_price", type="number", format="float", example=10000),
             @OA\Property(property="selling_price", type="number", format="float", example=15000),
     *             @OA\Property(property="attributes", type="object")
     *         )
     *     ),
     *     @OA\Response(
     *         response=201,
     *         description="Item created successfully",
     *         @OA\JsonContent(
     *              @OA\Property(property="message", type="string", example="Item berhasil ditambahkan."),
     *              @OA\Property(property="data", type="object",
     *                  @OA\Property(property="id", type="string", format="uuid"),
     *                  @OA\Property(property="name", type="string", example="Kopi Susu Gula Aren"),
     *                  @OA\Property(property="sku", type="string", example="KSGA-001"),
     *                  @OA\Property(property="cost_price", type="number", example=10000),
     *             @OA\Property(property="selling_price", type="number", example=15000),
     *                  @OA\Property(property="category_id", type="string", format="uuid"),
     *                  @OA\Property(property="uom_id", type="string", format="uuid"),
     *                  @OA\Property(property="attributes", type="object"),
     *                  @OA\Property(property="is_active", type="boolean", example=true)
     *              )
     *         )
     *     )
     * )
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'category_id' => 'nullable|uuid|exists:categories,id',
            'description' => 'nullable|string',
            'uom_id' => 'required|uuid|exists:uoms,id',
            'sku' => 'required|string|unique:items,sku',
            'cost_price' => 'required|numeric|min:0',
            'selling_price' => 'required|numeric|min:0',
            'attributes' => 'nullable|array',
            'is_active' => 'nullable|boolean'
        ]);

        try {
            return DB::transaction(function () use ($validated) {
                $tenantId = auth()->user()->tenant_id;

                $item = Item::create([
                    'tenant_id' => $tenantId,
                    'category_id' => $validated['category_id'] ?? null,
                    'uom_id' => $validated['uom_id'],
                    'name' => $validated['name'],
                    'sku' => $validated['sku'] ?? null,
                    'cost_price' => $validated['cost_price'],
                    'selling_price' => $validated['selling_price'],
                    'description' => $validated['description'] ?? null,
                    'attributes' => $validated['attributes'] ?? null,
                    'is_active' => $validated['is_active'] ?? true
                ]);

                // Also create a default variant for backward compatibility
                ItemVariant::create([
                    'item_id' => $item->id,
                    'uom_id' => $validated['uom_id'],
                    'sku' => $validated['sku'] ?? Str::slug($validated['name']) . '-' . time(),
                    'name' => 'Default',
                    'cost_price' => $validated['cost_price'],
                    'selling_price' => $validated['selling_price'],
                    'attributes' => $validated['attributes'] ?? [],
                    'is_active' => $validated['is_active'] ?? true
                ]);

                return response()->json([
                    'success' => true,
                    'message' => 'Item berhasil ditambahkan.',
                    'data' => $item
                ], 201);
            });
        } catch (\Exception $e) {
            Log::error('Store Item Error: ' . $e->getMessage(), ['exception' => $e]);
            return response()->json(['message' => 'Gagal menambahkan item: ' . $e->getMessage()], 500);
        }
    }

    /**
     * @OA\Get(
     *     path="/api/master-data/items/{id}",
     *     summary="Get item detail",
     *     tags={"Master Data - Items"},
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="string", format="uuid")),
     *     @OA\Response(
     *         response=200,
     *         description="Successful operation",
     *         @OA\JsonContent(
     *              @OA\Property(property="message", type="string", example="Detail item berhasil diambil."),
     *              @OA\Property(property="data", type="object",
     *                  @OA\Property(property="id", type="string", format="uuid"),
     *                  @OA\Property(property="name", type="string", example="Mie Goreng Indomie"),
     *                  @OA\Property(property="sku", type="string", example="MGI-001"),
     *                  @OA\Property(property="cost_price", type="number", example=2000),
                  @OA\Property(property="selling_price", type="number", example=2500),
     *                  @OA\Property(property="category_id", type="string", format="uuid"),
     *                  @OA\Property(property="uom_id", type="string", format="uuid"),
     *                  @OA\Property(property="attributes", type="object"),
     *                  @OA\Property(property="is_active", type="boolean", example=true)
     *              )
     *         )
     *     )
     * )
     */
    public function show($id)
    {
        $tenantId = auth()->user()->tenant_id;
        
        $item = DB::table('items')
            ->where('tenant_id', $tenantId)
            ->where('id', $id)
            ->first();

        if (!$item) {
            return response()->json(['message' => 'Data item tidak ditemukan.'], 404);
        }

        $variants = DB::table('item_variants')
            ->where('item_id', $id)
            ->get();

        return response()->json([
            'message' => 'Detail item berhasil diambil.',
            'data' => $item
        ]);
    }

    /**
     * @OA\Put(
     *     path="/api/master-data/items/{id}",
     *     summary="Update item",
     *     tags={"Master Data - Items"},
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="string", format="uuid")),
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             @OA\Property(property="name", type="string", example="Beras Rambutan Updated"),
     *             @OA\Property(property="category_id", type="string", format="uuid", nullable=true),
     *             @OA\Property(property="description", type="string", example="Beras premium pulen"),
     *             @OA\Property(property="is_active", type="boolean", example=true)
     *         )
     *     ),
     *     @OA\Response(
     *         response=200, 
     *         description="Item updated successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="message", type="string", example="Item berhasil diperbarui."),
     *             @OA\Property(property="data", type="object")
     *         )
     *     )
     * )
     */
    public function update(Request $request, $id)
    {
        $validated = $request->validate([
            'name' => 'sometimes|required|string|max:255',
            'category_id' => 'nullable|uuid|exists:categories,id',
            'uom_id' => 'nullable|uuid|exists:uoms,id',
            'sku' => 'nullable|string|unique:items,sku,' . $id,
            'cost_price' => 'numeric|min:0',
            'selling_price' => 'numeric|min:0',
            'description' => 'nullable|string',
            'attributes' => 'nullable|array',
            'is_active' => 'boolean'
        ]);

        try {
            return DB::transaction(function () use ($validated, $id) {
                $item = Item::where('tenant_id', auth()->user()->tenant_id)->where('id', $id)->first();
                
                if (!$item) {
                    return response()->json(['message' => 'Data item tidak ditemukan.'], 404);
                }

                $item->update($validated);

                // Sync with the default variant if it exists, or update the first one
                $variant = ItemVariant::where('item_id', $item->id)->first();
                if ($variant) {
                    $variant->update([
                        'uom_id' => $validated['uom_id'] ?? $variant->uom_id,
                        'sku' => $validated['sku'] ?? $variant->sku,
                        'cost_price' => $validated['cost_price'] ?? $variant->cost_price,
                        'selling_price' => $validated['selling_price'] ?? $variant->selling_price,
                        'attributes' => $validated['attributes'] ?? $variant->attributes,
                        'is_active' => $validated['is_active'] ?? $variant->is_active
                    ]);
                }

                return response()->json([
                    'message' => 'Item berhasil diperbarui.',
                    'data' => $item
                ]);
            });
        } catch (\Exception $e) {
            Log::error('Update Item Error: ' . $e->getMessage(), ['exception' => $e]);
            return response()->json(['message' => 'Gagal memperbarui item: ' . $e->getMessage()], 500);
        }
    }

    /**
     * @OA\Delete(
     *     path="/api/master-data/items/{id}",
     *     summary="Delete item",
     *     tags={"Master Data - Items"},
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="string", format="uuid")),
     *     @OA\Response(
     *         response=200,
     *         description="Item deleted successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="message", type="string", example="Item berhasil dihapus.")
     *         )
     *     )
     * )
     */
    public function destroy($id)
    {
        try {
            $item = Item::where('tenant_id', auth()->user()->tenant_id)->where('id', $id)->first();

            if (!$item) {
                return response()->json(['message' => 'Data item tidak ditemukan.'], 404);
            }

            $item->delete();

            return response()->json(['message' => 'Item berhasil dihapus.']);
        } catch (\Illuminate\Database\QueryException $e) {
            if ($e->errorInfo[1] == 1451) {
                return response()->json([
                    'message' => 'Item ini tidak bisa dihapus karena masih digunakan/terkait dengan data lain (misal: stok atau transaksi).'
                ], 422);
            }
            
            Log::error('Delete Item Database Error: ' . $e->getMessage());
            return response()->json(['message' => 'Terjadi kesalahan pada database.'], 500);
        } catch (\Exception $e) {
            Log::error('Delete Item Error: ' . $e->getMessage(), ['exception' => $e]);
            return response()->json(['message' => 'Gagal menghapus item: ' . $e->getMessage()], 500);
        }
    }
}
