<?php

namespace App\Modules\MasterData\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\MasterData\Models\Uom;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class UomController extends Controller
{
    /**
     * @OA\Get(
     *     path="/api/master-data/uoms",
     *     summary="List all units of measure",
     *     description="Get a list of global UOMs (tenant_id is null) and tenant-specific UOMs.",
     *     tags={"Master Data - UOMs"},
     *     security={{"bearerAuth":{}}},
     *     @OA\Response(
     *         response=200, 
     *         description="Successful operation",
     *         @OA\JsonContent(
     *             @OA\Property(property="message", type="string", example="Data satuan berhasil diambil."),
     *             @OA\Property(property="data", type="array", @OA\Items(
     *                 type="object",
     *                 @OA\Property(property="id", type="string", format="uuid"),
     *                 @OA\Property(property="name", type="string", example="Dus"),
     *                 @OA\Property(property="tenant_id", type="string", format="uuid", nullable=true)
     *             ))
     *         )
     *     )
     * )
     */
    public function index()
    {
        try {
            $tenantId = auth()->user()->tenant_id;
            
            $uoms = DB::table('uoms')
                ->where(function($query) use ($tenantId) {
                    $query->whereNull('tenant_id')
                          ->orWhere('tenant_id', $tenantId);
                })
                ->where('is_active', true)
                ->select(['id', 'name', 'tenant_id'])
                ->orderBy('name', 'asc')
                ->get();

            return response()->json([
                'message' => 'Data satuan berhasil diambil.',
                'data' => $uoms
            ]);
        } catch (\Exception $e) {
            Log::error('Index Uom Error: ' . $e->getMessage(), ['exception' => $e]);
            return response()->json(['message' => 'Gagal mengambil data satuan: ' . $e->getMessage()], 500);
        }
    }

    /**
     * @OA\Post(
     *     path="/api/master-data/uoms",
     *     summary="Create UOM",
     *     tags={"Master Data - UOMs"},
     *     security={{"bearerAuth":{}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"name"},
     *             @OA\Property(property="name", type="string", example="Renteng")
     *         )
     *     ),
     *     @OA\Response(
     *         response=201, 
     *         description="UOM created successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="message", type="string", example="Satuan berhasil ditambahkan."),
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="id", type="string", format="uuid"),
     *                 @OA\Property(property="tenant_id", type="string", format="uuid"),
     *                 @OA\Property(property="name", type="string", example="Renteng"),
     *                 @OA\Property(property="is_active", type="boolean", example=true)
     *             )
     *         )
     *     )
     * )
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:50'
        ]);

        try {
            $uom = Uom::create([
                'tenant_id' => auth()->user()->tenant_id,
                'name' => $validated['name'],
                'is_active' => true
            ]);

            return response()->json([
                'message' => 'Satuan berhasil ditambahkan.',
                'data' => $uom
            ], 201);
        } catch (\Exception $e) {
            Log::error('Store Uom Error: ' . $e->getMessage(), ['exception' => $e]);
            return response()->json(['message' => 'Gagal menambahkan satuan: ' . $e->getMessage()], 500);
        }
    }

    /**
     * @OA\Delete(
     *     path="/api/master-data/uoms/{id}",
     *     summary="Delete UOM",
     *     tags={"Master Data - UOMs"},
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="string", format="uuid")),
     *     @OA\Response(
     *         response=200, 
     *         description="UOM deleted successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="message", type="string", example="Satuan berhasil dihapus.")
     *         )
     *     )
     * )
     */
    public function destroy($id)
    {
        try {
            $uom = Uom::where('tenant_id', auth()->user()->tenant_id)->where('id', $id)->first();
            
            if (!$uom) {
                return response()->json(['message' => 'Data satuan tidak ditemukan.'], 404);
            }

            $uom->delete();
            return response()->json(['message' => 'Satuan berhasil dihapus.']);
        } catch (\Illuminate\Database\QueryException $e) {
            $isForeignKeyViolation = in_array($e->getCode(), ['23503', '23001']) || (isset($e->errorInfo[1]) && $e->errorInfo[1] == 1451);
            
            if ($isForeignKeyViolation) {
                return response()->json([
                    'message' => 'Satuan ini tidak bisa dihapus karena masih digunakan oleh satu atau beberapa produk.'
                ], 422);
            }
            
            Log::error('Delete UOM Database Error: ' . $e->getMessage());
            return response()->json(['message' => 'Terjadi kesalahan pada database.'], 500);
        } catch (\Exception $e) {
            Log::error('Delete Uom Error: ' . $e->getMessage(), ['exception' => $e]);
            return response()->json(['message' => 'Gagal menghapus satuan: ' . $e->getMessage()], 500);
        }
    }
}
