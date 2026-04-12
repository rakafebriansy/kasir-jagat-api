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
                $outlets = Outlet::where('tenant_id', $user->tenant_id)->get();
            } else {
                $outlets = $user->accessibleOutlets;
            }

            return response()->json([
                'message' => 'Data outlet berhasil diambil.',
                'data'    => $outlets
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
     * required={"tenant_id", "name"},
     * @OA\Property(property="tenant_id", type="string", format="uuid", example="9b1deb4d-3b7d-4bad-9bdd-2b0d7b3dcb6d"),
     * @OA\Property(property="name", type="string", example="North Branch Wholesale"),
     * @OA\Property(property="address", type="string", example="123 Wholesale Street, North District")
     * )
     * ),
     * @OA\Response(
     * response="201",
     * description="Outlet created successfully",
     * @OA\JsonContent(
     * @OA\Property(property="message", type="string", example="Outlet successfully added"),
     * @OA\Property(property="data", ref="#/components/schemas/Outlet")
     * )
     * ),
     * @OA\Response(
     * response="422",
     * description="Validation Error",
     * @OA\JsonContent(
     * @OA\Property(property="message", type="string", example="The selected tenant id is invalid.")
     * )
     * )
     * )
     */
    public function store(Request $request)
    {
        $validatedData = $request->validate([
            'tenant_id' => 'required|uuid|exists:tenants,id',
            'name'      => 'required|string|max:255',
            'address'   => 'nullable|string',
        ]);

        try {
            $outlet = Outlet::create($validatedData);

            return response()->json([
                'message' => 'Outlet berhasil ditambahkan.',
                'data'    => $outlet
            ], 201);
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error('Outlet Creation Error: ' . $e->getMessage(), ['exception' => $e]);
            return response()->json(['message' => 'Gagal menambah outlet: ' . $e->getMessage()], 500);
        }
    }
}