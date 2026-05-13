<?php

namespace App\Modules\MasterData\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\MasterData\Models\Category;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class CategoryController extends Controller
{
    /**
     * @OA\Get(
     *     path="/api/master-data/categories",
     *     summary="List all categories",
     *     tags={"Master Data - Categories"},
     *     security={{"bearerAuth":{}}},
     *     @OA\Response(
     *         response=200, 
     *         description="Successful operation",
     *         @OA\JsonContent(
     *             @OA\Property(property="message", type="string", example="Data kategori berhasil diambil."),
     *             @OA\Property(property="data", type="array", @OA\Items(
     *                 type="object",
     *                 @OA\Property(property="id", type="string", format="uuid"),
     *                 @OA\Property(property="name", type="string", example="Makanan Ringan"),
     *                 @OA\Property(property="slug", type="string", example="makanan-ringan")
     *             ))
     *         )
     *     )
     * )
     */
    public function index()
    {
        try {
            $categories = DB::table('categories')
                ->where('tenant_id', auth()->user()->tenant_id)
                ->orderBy('name', 'asc')
                ->get();
            return response()->json([
                'message' => 'Data kategori berhasil diambil.',
                'data' => $categories
            ]);
        } catch (\Exception $e) {
            Log::error('Index Category Error: ' . $e->getMessage(), ['exception' => $e]);
            return response()->json(['message' => 'Gagal mengambil data kategori: ' . $e->getMessage()], 500);
        }
    }

    /**
     * @OA\Post(
     *     path="/api/master-data/categories",
     *     summary="Create category",
     *     tags={"Master Data - Categories"},
     *     security={{"bearerAuth":{}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"name"},
     *             @OA\Property(property="name", type="string", example="Minuman Berkarbonasi")
     *         )
     *     ),
     *     @OA\Response(
     *         response=201, 
     *         description="Category created successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="message", type="string", example="Kategori berhasil ditambahkan."),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="id", type="string", format="uuid"),
     *                 @OA\Property(property="name", type="string", example="Minuman Berkarbonasi"),
     *                 @OA\Property(property="slug", type="string", example="minuman-berkarbonasi")
     *             )
     *         )
     *     )
     * )
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255'
        ]);

        try {
            $category = Category::create([
                'tenant_id' => auth()->user()->tenant_id,
                'name' => $validated['name'],
                'slug' => Str::slug($validated['name'])
            ]);

            return response()->json([
                'message' => 'Kategori berhasil ditambahkan.',
                'data' => $category
            ], 201);
        } catch (\Exception $e) {
            Log::error('Store Category Error: ' . $e->getMessage(), ['exception' => $e]);
            return response()->json(['message' => 'Gagal menambahkan kategori: ' . $e->getMessage()], 500);
        }
    }

    /**
     * @OA\Put(
     *     path="/api/master-data/categories/{id}",
     *     summary="Update category",
     *     tags={"Master Data - Categories"},
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="string", format="uuid")),
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"name"},
     *             @OA\Property(property="name", type="string", example="Minuman Berkarbonasi Baru")
     *         )
     *     ),
     *     @OA\Response(
     *         response=200, 
     *         description="Category updated successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="message", type="string", example="Kategori berhasil diperbaharui."),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="id", type="string", format="uuid"),
     *                 @OA\Property(property="name", type="string", example="Minuman Berkarbonasi Baru"),
     *                 @OA\Property(property="slug", type="string", example="minuman-berkarbonasi-baru")
     *             )
     *         )
     *     )
     * )
     */
    public function update(Request $request, $id)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255'
        ]);

        try {
            $category = Category::where('tenant_id', auth()->user()->tenant_id)->where('id', $id)->first();
            
            if (!$category) {
                return response()->json(['message' => 'Data kategori tidak ditemukan.'], 404);
            }

            $category->update([
                'name' => $validated['name'],
                'slug' => Str::slug($validated['name'])
            ]);

            return response()->json([
                'message' => 'Kategori berhasil diperbaharui.',
                'data' => $category
            ]);
        } catch (\Exception $e) {
            Log::error('Update Category Error: ' . $e->getMessage(), ['exception' => $e]);
            return response()->json(['message' => 'Gagal memperbaharui kategori: ' . $e->getMessage()], 500);
        }
    }

    /**
     * @OA\Delete(
     *     path="/api/master-data/categories/{id}",
     *     summary="Delete category",
     *     tags={"Master Data - Categories"},
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="string", format="uuid")),
     *     @OA\Response(
     *         response=200, 
     *         description="Category deleted successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="message", type="string", example="Kategori berhasil dihapus.")
     *         )
     *     )
     * )
     */
    public function destroy($id)
    {
        try {
            $category = Category::where('tenant_id', auth()->user()->tenant_id)->where('id', $id)->first();
            if (!$category) {
                return response()->json(['message' => 'Data kategori tidak ditemukan.'], 404);
            }
            $category->delete();
            return response()->json(['message' => 'Kategori berhasil dihapus.']);
        } catch (\Illuminate\Database\QueryException $e) {
            $isForeignKeyViolation = in_array($e->getCode(), ['23503', '23001']) || (isset($e->errorInfo[1]) && $e->errorInfo[1] == 1451);
            
            if ($isForeignKeyViolation) {
                return response()->json([
                    'message' => 'Kategori ini tidak bisa dihapus karena masih digunakan oleh satu atau beberapa produk.'
                ], 422);
            }
            
            Log::error('Delete Category Database Error: ' . $e->getMessage());
            return response()->json(['message' => 'Terjadi kesalahan pada database.'], 500);
        } catch (\Exception $e) {
            Log::error('Delete Category Error: ' . $e->getMessage(), ['exception' => $e]);
            return response()->json(['message' => 'Gagal menghapus kategori: ' . $e->getMessage()], 500);
        }
    }
}
