<?php

namespace App\Modules\Core\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Core\Models\Tenant;
use Illuminate\Http\Request;
use OpenApi\Annotations as OA;

class TenantController extends Controller
{
    /**
     * @OA\Get(
     * path="/api/core/tenants",
     * summary="Retrieve all tenants",
     * description="Get a list of all registered companies/tenants along with their outlets.",
     * tags={"Core - Tenant"},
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
        $tenants = Tenant::with('outlets')->get();
        return response()->json(['data' => $tenants]);
    }

    /**
     * @OA\Post(
     * path="/api/core/tenants",
     * summary="Register a new tenant",
     * description="Create a new company/tenant in the system.",
     * tags={"Core - Tenant"},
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
        $validatedData = $request->validate([
            'name'      => 'required|string|max:255',
            'is_active' => 'boolean',
        ]);

        $tenant = Tenant::create($validatedData);

        return response()->json([
            'message' => 'Tenant successfully registered',
            'data'    => $tenant
        ], 201);
    }
}