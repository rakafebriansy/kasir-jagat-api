<?php

namespace App\Modules\Partner\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Partner\Models\Customer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class CustomerController extends Controller
{
    /**
     * @OA\Get(
     * path="/api/partners/customers",
     * tags={"Partners - Customer"},
     * summary="Get all customers",
     * description="Retrieves a list of all customers belonging to the authenticated tenant.",
     * security={{"bearerAuth": {}}},
     * @OA\Response(
     * response="200", description="Successful operation",
     * @OA\JsonContent(
     * @OA\Property(property="message", type="string", example="Data pelanggan berhasil diambil."),
     * @OA\Property(property="data", type="array", @OA\Items(type="object"))
     * )
     * ),
     * @OA\Response(response="500", description="Server Error", @OA\JsonContent(@OA\Property(property="message", type="string", example="Gagal mengambil data pelanggan.")))
     * )
     */
    public function index()
    {
    try {
            $customers = \Illuminate\Support\Facades\DB::table('customers')
                ->where('tenant_id', auth()->user()->tenant_id)
                ->orderBy('name', 'asc')
                ->get();
            return response()->json([
                'message' => 'Data pelanggan berhasil diambil.',
                'data' => $customers
            ]);
        } catch (\Exception $e) {
            Log::error('Index Customer Error: ' . $e->getMessage(), ['exception' => $e]);
            return response()->json(['message' => 'Gagal mengambil data pelanggan: ' . $e->getMessage()], 500);
        }
    }

    /**
     * @OA\Post(
     * path="/api/partners/customers",
     * tags={"Partners - Customer"},
     * summary="Create new customer",
     * description="Creates a new customer for the current tenant.",
     * security={{"bearerAuth": {}}},
     * @OA\RequestBody(
     * required=true,
     * @OA\JsonContent(
     * required={"name"},
     * @OA\Property(property="name", type="string", example="Toko Berkah"),
     * @OA\Property(property="phone", type="string", example="08123456789"),
     * @OA\Property(property="email", type="string", format="email"),
     * @OA\Property(property="address", type="string"),
     * )
     * ),
     * @OA\Response(
     * response="201", description="Customer created successfully",
     * @OA\JsonContent(@OA\Property(property="message", type="string", example="Pelanggan berhasil ditambahkan."), @OA\Property(property="data", type="object"))
     * ),
     * @OA\Response(response="500", description="Server Error", @OA\JsonContent(@OA\Property(property="message", type="string", example="Gagal menambahkan pelanggan.")))
     * )
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name'         => 'required|string|max:255',
            'phone'        => 'nullable|string',
            'email'        => 'nullable|email',
            'address'      => 'nullable|string',
            'pricelist_id' => [
                'nullable',
                'uuid',
                \Illuminate\Validation\Rule::exists('pricelists', 'id')->where(function ($query) {
                    $query->where('tenant_id', auth()->user()->tenant_id);
                }),
            ],
        ]);

        try {
            $validated['tenant_id'] = auth()->user()->tenant_id;
            $customer = Customer::create($validated);

            return response()->json(['message' => 'Pelanggan berhasil ditambahkan.', 'data' => $customer], 201);
        } catch (\Exception $e) {
            Log::error('Store Customer Error: ' . $e->getMessage(), ['exception' => $e]);
            return response()->json(['message' => 'Gagal menambahkan pelanggan: ' . $e->getMessage()], 500);
        }
    }

    /**
     * @OA\Put(
     * path="/api/partners/customers/{id}",
     * tags={"Partners - Customer"},
     * summary="Update customer data",
     * description="Updates an existing customer record for the current tenant.",
     * security={{"bearerAuth": {}}},
     * @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="string", format="uuid")),
     * @OA\RequestBody(
     * required=true,
     * @OA\JsonContent(@OA\Property(property="name", type="string", example="Toko Berkah Baru"))
     * ),
     * @OA\Response(
     * response="200", description="Customer updated successfully",
     * @OA\JsonContent(@OA\Property(property="message", type="string", example="Data pelanggan berhasil diperbarui."), @OA\Property(property="data", type="object"))
     * ),
     * @OA\Response(response="404", description="Not Found", @OA\JsonContent(@OA\Property(property="message", type="string", example="Data pelanggan tidak ditemukan."))),
     * @OA\Response(response="500", description="Server Error", @OA\JsonContent(@OA\Property(property="message", type="string", example="Gagal memperbarui data pelanggan.")))
     * )
     */
    public function update(Request $request, $id)
    {
        $validated = $request->validate([
            'name'         => 'sometimes|required|string|max:255',
            'phone'        => 'nullable|string',
            'email'        => 'nullable|email',
            'address'      => 'nullable|string',
            'pricelist_id' => [
                'nullable',
                'uuid',
                \Illuminate\Validation\Rule::exists('pricelists', 'id')->where(function ($query) {
                    $query->where('tenant_id', auth()->user()->tenant_id);
                }),
            ],
        ]);

        $customer = Customer::where('tenant_id', auth()->user()->tenant_id)->where('id', $id)->first();
        if (!$customer) {
            return response()->json(['message' => 'Data pelanggan tidak ditemukan.'], 404);
        }

        try {
            $customer->update($validated);
            return response()->json(['message' => 'Data pelanggan berhasil diperbarui.', 'data' => $customer]);
        } catch (\Exception $e) {
            Log::error('Update Customer Error: ' . $e->getMessage(), ['exception' => $e]);
            return response()->json(['message' => 'Gagal memperbarui data pelanggan: ' . $e->getMessage()], 500);
        }
    }

    /**
     * @OA\Delete(
     * path="/api/partners/customers/{id}",
     * tags={"Partners - Customer"},
     * summary="Delete customer",
     * description="Deletes a customer record from the system.",
     * security={{"bearerAuth": {}}},
     * @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="string", format="uuid")),
     * @OA\Response(
     * response="200", description="Customer deleted successfully",
     * @OA\JsonContent(@OA\Property(property="message", type="string", example="Pelanggan berhasil dihapus."))
     * ),
     * @OA\Response(response="500", description="Server Error", @OA\JsonContent(@OA\Property(property="message", type="string", example="Gagal menghapus pelanggan.")))
     * )
     */
    public function destroy($id)
    {
        $customer = Customer::where('tenant_id', auth()->user()->tenant_id)->where('id', $id)->first();
        
        if (!$customer) {
            return response()->json(['message' => 'Data pelanggan tidak ditemukan.'], 404);
        }

        // 1. Check for active receivables (Piutang)
        $hasActiveReceivables = \Illuminate\Support\Facades\DB::table('account_receivables')
            ->where('customer_id', $id)
            ->where('amount_due', '>', 0)
            ->exists();

        if ($hasActiveReceivables) {
            return response()->json([
                'message' => 'Pelanggan tidak dapat dihapus karena masih memiliki piutang yang belum lunas.'
            ], 422);
        }

        // 2. Check for ANY history (even if paid) to maintain audit trail
        $hasHistory = \Illuminate\Support\Facades\DB::table('sales_orders')
            ->where('customer_id', $id)
            ->exists();

        if ($hasHistory) {
            return response()->json([
                'message' => 'Pelanggan tidak dapat dihapus karena memiliki riwayat transaksi (Pesanan Penjualan).'
            ], 422);
        }

        try {
            $customer->delete();
            
            return response()->json(['message' => 'Pelanggan berhasil dihapus.']);
        } catch (\Illuminate\Database\QueryException $e) {
            if ($e->errorInfo[1] == 1451) {
                return response()->json([
                    'message' => 'Pelanggan ini tidak bisa dihapus karena masih digunakan/terkait dengan data lain.'
                ], 422);
            }
            
            Log::error('Delete Customer Database Error: ' . $e->getMessage());
            return response()->json(['message' => 'Terjadi kesalahan pada database.'], 500);
        } catch (\Exception $e) {
            Log::error('Delete Customer Error: ' . $e->getMessage(), ['exception' => $e]);
            return response()->json(['message' => 'Gagal menghapus pelanggan: ' . $e->getMessage()], 500);
        }
    }
}
