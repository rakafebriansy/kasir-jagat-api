<?php

namespace App\Modules\Core\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Core\Models\Tenant;
use Illuminate\Http\Request;
use OpenApi\Annotations as OA;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;

class TenantController extends Controller
{
    /**
     * @OA\Get(
     * path="/api/core/tenants",
     * summary="Retrieve all tenants",
     * description="Get a list of all registered companies/tenants along with their outlets.",
     * tags={"Core - Tenant"},
     * security={{"bearerAuth": {}}},
     * @OA\Response(
     * response="200",
     * description="Successful operation",
     * @OA\JsonContent(
     * @OA\Property(property="data", type="array", @OA\Items(ref="#/components/schemas/Tenant"))
     * )
     * )
     * )
     */
    public function index()
    {
        try {
            $tenants = \Illuminate\Support\Facades\DB::table('tenants')->orderBy('name', 'asc')->get();
            $outlets = \Illuminate\Support\Facades\DB::table('outlets')
                ->whereIn('tenant_id', $tenants->pluck('id'))
                ->get()
                ->groupBy('tenant_id');
                
            foreach ($tenants as $tenant) {
                $tenant->is_active = (bool) $tenant->is_active;
                $tenant->outlets = $outlets->get($tenant->id, []);
            }
            
            return response()->json([
                'message' => 'Data tenant berhasil diambil.',
                'data' => $tenants
            ]);
        } catch (\Exception $e) {
            Log::error('Index Tenant Error: ' . $e->getMessage(), ['exception' => $e]);
            return response()->json(['message' => 'Gagal mengambil data tenant: ' . $e->getMessage()], 500);
        }
    }

    /**
     * @OA\Post(
     * path="/api/core/tenants",
     * summary="Register a new tenant",
     * description="Create a new company/tenant in the system.",
     * tags={"Core - Tenant"},
     * security={{"bearerAuth": {}}},
     * @OA\RequestBody(
     * required=true,
     * @OA\JsonContent(
     * required={"name"},
     * @OA\Property(property="name", type="string", example="PT Grosir Nusantara"),
     * @OA\Property(property="is_active", type="boolean", example=true)
     * )
     * ),
     * @OA\Response(
     * response="201",
     * description="Tenant created successfully",
     * @OA\JsonContent(
     * @OA\Property(property="message", type="string", example="Tenant successfully registered"),
     * @OA\Property(property="data", ref="#/components/schemas/Tenant")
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
        $user = auth()->user();

        // Validasi: User yang sudah memiliki tenant tidak bisa membuat tenant lagi
        if ($user && $user->tenant_id) {
            return response()->json([
                'message' => 'User sudah memiliki tenant dan tidak bisa membuat tenant baru.'
            ], 400);
        }

        $validatedData = $request->validate([
            'name'      => 'required|string|max:255',
            'is_active' => 'boolean',
        ]);

        try {
            DB::beginTransaction();

            $tenant = Tenant::create($validatedData);

            // Otomatis memperbarui tenant_id pada akun user
            if ($user) {
                $user->tenant_id = $tenant->id;
                $user->save();
            }

            DB::commit();

            return response()->json([
                'message' => 'Tenant berhasil didaftarkan.',
                'data'    => $tenant
            ], 201);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Tenant Creation Error: ' . $e->getMessage(), ['exception' => $e]);
            return response()->json(['message' => 'Gagal mendaftar tenant: ' . $e->getMessage()], 500);
        }
    }

}