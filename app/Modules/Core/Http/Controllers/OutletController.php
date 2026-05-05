<?php

namespace App\Modules\Core\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Core\Models\Outlet;
use Illuminate\Http\Request;
use OpenApi\Annotations as OA;

class OutletController extends Controller
{
    /**
     * @OA\Get(
     * path="/api/core/outlets",
     * summary="Retrieve all outlets",
     * description="Get a list of outlets. If the user is a tenant, returns all outlets for their tenant. If an employee, returns outlets they have access to.",
     * tags={"Core - Outlet"},
     * security={{"bearerAuth": {}}},
     * @OA\Response(
     * response="200",
     * description="Successful operation",
     * @OA\JsonContent(
     * @OA\Property(property="data", type="array", @OA\Items(ref="#/components/schemas/Outlet"))
     * )
     * )
     * )
     */
    public function index()
    {
        try {
            $user = auth()->user();
            
            if ($user->role === 'tenant') {
                $outlets = Outlet::where('tenant_id', $user->tenant_id)->orderBy('name', 'asc')->get();
            } else {
                $outlets = $user->accessibleOutlets()->orderBy('name', 'asc')->get();
            }

            $outletsData = $outlets->map(function($o) {
                return array_merge($o->toArray(), [
                    'is_tax_active' => $o->is_tax_active ? true : false,
                    'tax_percentage' => $o->tax_percentage !== null ? (float)$o->tax_percentage : null,
                ]);
            });

            return response()->json([
                'success' => true,
                'message' => 'Data outlet berhasil diambil.',
                'data'    => $outletsData
            ]);
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error('Index Outlet Error: ' . $e->getMessage(), ['exception' => $e]);
            return response()->json(['message' => 'Gagal mengambil data outlet: ' . $e->getMessage()], 500);
        }
    }

    /**
     * @OA\Post(
     * path="/api/core/outlets",
     * summary="Create a new outlet",
     * description="Add a new physical branch or store to an existing tenant.",
     * tags={"Core - Outlet"},
     * security={{"bearerAuth": {}}},
     * @OA\RequestBody(
     * required=true,
     * @OA\JsonContent(
     * required={"name"},
     * @OA\Property(property="name", type="string", example="North Branch Wholesale"),
     * @OA\Property(property="address", type="string", example="123 Wholesale Street, North District")
     * )
     * ),
     * @OA\Response(
     * response="201",
     * description="Outlet created successfully",
     * @OA\JsonContent(
     * @OA\Property(property="message", type="string", example="Outlet berhasil ditambahkan."),
     * @OA\Property(property="data", ref="#/components/schemas/Outlet")
     * )
     * ),
     * @OA\Response(
     * response="422",
     * description="Validation Error",
     * @OA\JsonContent(
     * @OA\Property(property="message", type="string", example="The name field is required.")
     * )
     * )
     * )
     */
    public function store(Request $request)
    {
        $validatedData = $request->validate([
            'name'           => 'required|string|max:255',
            'address'        => 'nullable|string|max:500',
            'is_tax_active'  => 'nullable|boolean',
            'tax_percentage' => 'nullable|numeric|min:0|max:100',
        ]);
        
        $validatedData['tenant_id'] = $request->user()->tenant_id;

        try {
            $outlet = Outlet::create($validatedData);

            return response()->json([
                'success' => true,
                'message' => 'Outlet berhasil ditambahkan.',
                'data'    => array_merge($outlet->toArray(), [
                    'is_tax_active' => (bool)$outlet->is_tax_active,
                    'tax_percentage' => (float)$outlet->tax_percentage,
                ])
            ], 201);
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error('Outlet Creation Error: ' . $e->getMessage(), ['exception' => $e]);
            return response()->json(['message' => 'Gagal menambah outlet: ' . $e->getMessage()], 500);
        }
    }

    /**
     * @OA\Put(
     * path="/api/core/outlets/{id}",
     * summary="Update an outlet",
     * description="Update the name and/or address of an existing outlet belonging to the authenticated tenant.",
     * tags={"Core - Outlet"},
     * security={{"bearerAuth": {}}},
     * @OA\Parameter(
     * name="outlet",
     * in="path",
     * required=true,
     * @OA\Schema(type="string", format="uuid")
     * ),
     * @OA\RequestBody(
     * required=true,
     * @OA\JsonContent(
     * required={"name"},
     * @OA\Property(property="name", type="string", example="Nama Outlet Baru"),
     * @OA\Property(property="address", type="string", example="Jl. Alamat Baru No. 456"),
     * @OA\Property(property="print_header", type="string", example="Grosir Nusantara Surabaya"),
     * @OA\Property(property="print_phone", type="string", example="08123456789"),
     * @OA\Property(property="print_footer", type="string", example="Terima kasih atas kunjungan Anda!")
     * )
     * ),
     * @OA\Response(
     * response="200",
     * description="Outlet updated successfully",
     * @OA\JsonContent(
     * @OA\Property(property="message", type="string", example="Outlet berhasil diperbarui"),
     * @OA\Property(property="data", ref="#/components/schemas/Outlet")
     * )
     * ),
     * @OA\Response(
     * response="404",
     * description="Outlet not found or not owned by tenant",
     * @OA\JsonContent(
     * @OA\Property(property="message", type="string", example="Outlet tidak ditemukan")
     * )
     * )
     * )
     */
    public function update(Request $request, $id)
    {
        $outlet = Outlet::findOrFail($id);
        if ($outlet->tenant_id !== $request->user()->tenant_id) {
            return response()->json([
                'message' => 'Outlet tidak ditemukan',
            ], 404);
        }

        // Only tenant can update outlet settings
        if ($request->user()->role !== 'tenant') {
            return response()->json([
                'message' => 'Hanya owner yang dapat mengubah pengaturan outlet.',
            ], 403);
        }

        $validated = $request->validate([
            'name'           => 'required|string|max:255',
            'address'        => 'nullable|string|max:500',
            'print_header'   => 'nullable|string|max:255',
            'print_phone'    => 'nullable|string|max:20',
            'print_footer'   => 'nullable|string|max:500',
            'is_tax_active'  => 'nullable|boolean',
            'tax_percentage' => 'nullable|numeric|min:0|max:100',
        ]);

        $outlet->update($validated);

        return response()->json([
            'success' => true,
            'message' => 'Outlet berhasil diperbarui',
            'data'    => array_merge($outlet->fresh()->toArray(), [
                'is_tax_active' => (bool)$outlet->is_tax_active,
                'tax_percentage' => (float)$outlet->tax_percentage,
                'print_header' => $outlet->print_header,
                'print_phone' => $outlet->print_phone,
                'print_footer' => $outlet->print_footer,
            ]),
        ]);
    }

    /**
     * @OA\Delete(
     * path="/api/core/outlets/{id}",
     * summary="Delete an outlet",
     * description="Delete an outlet belonging to the authenticated tenant. Will fail if the outlet has active relations (stocks, inbounds, adjustments, or orders).",
     * tags={"Core - Outlet"},
     * security={{"bearerAuth": {}}},
     * @OA\Parameter(
     * name="outlet",
     * in="path",
     * required=true,
     * @OA\Schema(type="string", format="uuid")
     * ),
     * @OA\Response(
     * response="200",
     * description="Outlet deleted successfully",
     * @OA\JsonContent(
     * @OA\Property(property="message", type="string", example="Outlet berhasil dihapus"),
     * @OA\Property(property="data", type="null")
     * )
     * ),
     * @OA\Response(
     * response="422",
     * description="Outlet still has active relations",
     * @OA\JsonContent(
     * @OA\Property(property="message", type="string", example="Outlet tidak dapat dihapus karena masih memiliki data transaksi terkait.")
     * )
     * ),
     * @OA\Response(
     * response="404",
     * description="Outlet not found or not owned by tenant",
     * @OA\JsonContent(
     * @OA\Property(property="message", type="string", example="Outlet tidak ditemukan")
     * )
     * )
     * )
     */
    public function destroy(Request $request, $id)
    {
        $outlet = Outlet::findOrFail($id);
        if ($outlet->tenant_id !== $request->user()->tenant_id) {
            return response()->json([
                'message' => 'Outlet tidak ditemukan',
            ], 404);
        }

        $hasRelations = $outlet->stocks()->exists()
            || $outlet->inbounds()->exists()
            || $outlet->adjustments()->exists()
            || $outlet->orders()->exists();

        if ($hasRelations) {
            return response()->json([
                'message' => 'Outlet tidak dapat dihapus karena masih memiliki data transaksi terkait.',
            ], 422);
        }

        $outlet->delete();

        return response()->json([
            'message' => 'Outlet berhasil dihapus',
            'data'    => null,
        ]);
    }
}