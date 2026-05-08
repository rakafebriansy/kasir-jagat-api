<?php

namespace App\Modules\Partner\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Partner\Models\Supplier;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class SupplierController extends Controller
{
    /**
     * @OA\Get(
     * path="/api/partners/suppliers",
     * tags={"Partners - Supplier"},
     * summary="Get all suppliers",
     * description="Retrieves a list of all suppliers belonging to the authenticated tenant.",
     * security={{"bearerAuth": {}}},
     * @OA\Response(
     * response="200", description="Successful operation",
     * @OA\JsonContent(
     * @OA\Property(property="message", type="string", example="Data pemasok berhasil diambil."),
     * @OA\Property(property="data", type="array", @OA\Items(type="object"))
     * )
     * ),
     * @OA\Response(response="500", description="Server Error", @OA\JsonContent(@OA\Property(property="message", type="string", example="Gagal mengambil data pemasok.")))
     * )
     */
    public function index()
    {
        try {
            $suppliers = \Illuminate\Support\Facades\DB::table('suppliers')
                ->where('tenant_id', auth()->user()->tenant_id)
                ->orderBy('name', 'asc')
                ->get();
            return response()->json([
                'message' => 'Data pemasok berhasil diambil.',
                'data' => $suppliers
            ]);
        } catch (\Exception $e) {
            Log::error('Index Supplier Error: ' . $e->getMessage(), ['exception' => $e]);
            return response()->json(['message' => 'Gagal mengambil data pemasok: ' . $e->getMessage()], 500);
        }
    }

    /**
     * @OA\Post(
     * path="/api/partners/suppliers",
     * tags={"Partners - Supplier"},
     * summary="Create new supplier",
     * description="Creates a new supplier record.",
     * security={{"bearerAuth": {}}},
     * @OA\RequestBody(
     * required=true,
     * @OA\JsonContent(
     * required={"name"},
     * @OA\Property(property="name", type="string", example="PT Indofood"),
     * @OA\Property(property="contact_person", type="string", example="Bapak Anton"),
     * )
     * ),
     * @OA\Response(
     * response="201", description="Supplier created successfully",
     * @OA\JsonContent(@OA\Property(property="message", type="string", example="Pemasok berhasil ditambahkan."), @OA\Property(property="data", type="object"))
     * ),
     * @OA\Response(response="500", description="Server Error", @OA\JsonContent(@OA\Property(property="message", type="string", example="Gagal menambahkan pemasok.")))
     * )
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name'              => 'required|string|max:255',
            'phone'             => 'nullable|string',
            'email'             => 'nullable|email',
            'address'           => 'nullable|string',
            'contact_person'    => 'nullable|string',
        ]);
        try {
            $validated['tenant_id'] = auth()->user()->tenant_id;
            $supplier = Supplier::create($validated);

            return response()->json(['message' => 'Pemasok berhasil ditambahkan.', 'data' => $supplier], 201);
        } catch (\Exception $e) {
            Log::error('Store Supplier Error: ' . $e->getMessage(), ['exception' => $e]);
            return response()->json(['message' => 'Gagal menambahkan pemasok: ' . $e->getMessage()], 500);
        }
    }

    /**
     * @OA\Put(
     * path="/api/partners/suppliers/{id}",
     * tags={"Partners - Supplier"},
     * summary="Update supplier data",
     * description="Updates an existing supplier record.",
     * security={{"bearerAuth": {}}},
     * @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="string", format="uuid")),
     * @OA\RequestBody(
     * required=true,
     * @OA\JsonContent(@OA\Property(property="name", type="string", example="PT Indofood Global"))
     * ),
     * @OA\Response(
     * response="200", description="Supplier updated successfully",
     * @OA\JsonContent(@OA\Property(property="message", type="string", example="Data pemasok berhasil diperbarui."), @OA\Property(property="data", type="object"))
     * ),
     * @OA\Response(response="500", description="Server Error", @OA\JsonContent(@OA\Property(property="message", type="string", example="Gagal memperbarui data pemasok.")))
     * )
     */
    public function update(Request $request, $id)
    {
        $validated = $request->validate([
            'name'              => 'sometimes|required|string|max:255',
            'phone'             => 'nullable|string',
            'email'             => 'nullable|email',
            'address'           => 'nullable|string',
            'contact_person'    => 'nullable|string',
        ]);

        $supplier = Supplier::where('tenant_id', auth()->user()->tenant_id)->where('id', $id)->first();
        if (!$supplier) {
            return response()->json(['message' => 'Data pemasok tidak ditemukan.'], 404);
        }

        try {
            $supplier->update($validated);
            return response()->json(['message' => 'Data pemasok berhasil diperbarui.', 'data' => $supplier]);
        } catch (\Exception $e) {
            Log::error('Update Supplier Error: ' . $e->getMessage(), ['exception' => $e]);
            return response()->json(['message' => 'Gagal memperbarui data pemasok: ' . $e->getMessage()], 500);
        }
    }

    /**
     * @OA\Delete(
     * path="/api/partners/suppliers/{id}",
     * tags={"Partners - Supplier"},
     * summary="Delete supplier",
     * description="Deletes a supplier record from the system.",
     * security={{"bearerAuth": {}}},
     * @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="string", format="uuid")),
     * @OA\Response(
     * response="200", description="Supplier deleted successfully",
     * @OA\JsonContent(@OA\Property(property="message", type="string", example="Pemasok berhasil dihapus."))
     * ),
     * @OA\Response(response="500", description="Server Error", @OA\JsonContent(@OA\Property(property="message", type="string", example="Gagal menghapus pemasok.")))
     * )
     */
    public function destroy($id)
    {
        $supplier = Supplier::where('tenant_id', auth()->user()->tenant_id)->where('id', $id)->first();
        if (!$supplier) {
            return response()->json(['message' => 'Data pemasok tidak ditemukan.'], 404);
        }

        // 1. Check for active payables (Hutang)
        $hasActivePayables = \Illuminate\Support\Facades\DB::table('account_payables')
            ->where('supplier_id', $id)
            ->where('amount_due', '>', 0)
            ->exists();

        if ($hasActivePayables) {
            return response()->json([
                'message' => 'Pemasok tidak dapat dihapus karena masih memiliki hutang yang belum lunas.'
            ], 422);
        }

        // 2. Check for ANY history (even if paid) to maintain audit trail
        $hasHistory = \Illuminate\Support\Facades\DB::table('stock_inbounds')
            ->where('supplier_id', $id)
            ->exists();

        if ($hasHistory) {
            return response()->json([
                'message' => 'Pemasok tidak dapat dihapus karena memiliki riwayat transaksi (Stok Masuk).'
            ], 422);
        }

        try {
            $supplier->delete();
            
            return response()->json(['message' => 'Pemasok berhasil dihapus.']);
        } catch (\Illuminate\Database\QueryException $e) {
            if ($e->errorInfo[1] == 1451) {
                return response()->json([
                    'message' => 'Pemasok ini tidak bisa dihapus karena masih digunakan/terkait dengan data lain.'
                ], 422);
            }
            
            Log::error('Delete Supplier Database Error: ' . $e->getMessage());
            return response()->json(['message' => 'Terjadi kesalahan pada database.'], 500);
        } catch (\Exception $e) {
            Log::error('Delete Supplier Error: ' . $e->getMessage(), ['exception' => $e]);
            return response()->json(['message' => 'Gagal menghapus pemasok: ' . $e->getMessage()], 500);
        }
    }
}
