<?php

namespace App\Modules\Core\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;

class AuthController extends Controller
{    /**
     * @OA\Post(
     * path="/api/core/auth/login",
     * tags={"Core - Auth"},
     * summary="Login User",
     * description="Authenticates a user and returns a token.",
     * @OA\RequestBody(
     * required=true,
     * @OA\JsonContent(
     * required={"email", "password"},
     * @OA\Property(property="email", type="string", format="email", example="owner@grosir.com"),
     * @OA\Property(property="password", type="string", format="password", example="password123")
     * )
     * ),
     * @OA\Response(
     * response="200", description="Login successful",
     * @OA\JsonContent(
     * @OA\Property(property="message", type="string", example="Login berhasil."),
     * @OA\Property(property="token", type="string"),
     * @OA\Property(property="user", type="object")
     * )
     * ),
     * @OA\Response(
     * response="401", description="Invalid credentials",
     * @OA\JsonContent(@OA\Property(property="message", type="string", example="Email atau kata sandi salah."))
     * ),
     * @OA\Response(
     * response="500", description="Server Error",
     * @OA\JsonContent(@OA\Property(property="message", type="string", example="Terjadi kesalahan pada server saat login."))
     * )
     * )
     */
    public function login(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
            'password' => 'required',
        ]);

        $user = User::where('email', $request->email)->first();

        if (!$user || !Hash::check($request->password, $user->password)) {
            return response()->json(['message' => 'Email atau kata sandi salah.'], 401);
        }

        try {
            $token = $user->createToken('kasir-jagat-auth-token')->plainTextToken;

            return response()->json([
                'message' => 'Login berhasil.',
                'data' => [
                    'token' => $token,
                    'user' => $user
                ]
            ]);

        }
        catch (\Exception $e) {
            Log::error('Login Error: ' . $e->getMessage(), ['exception' => $e]);
            return response()->json([
                'message' => 'Gagal memproses data: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * @OA\Post(
     * path="/api/core/auth/register-tenant",
     * tags={"Core - Auth"},
     * summary="[SAAS] Register a new Tenant (Owner)",
     * description="Endpoint for new SAAS client registration. Requires Super Admin verification.",
     * @OA\Response(
     * response="501", 
     * description="Not Implemented Yet",
     * @OA\JsonContent(
     * @OA\Property(property="message", type="string", example="Fitur registrasi tenant belum tersedia.")
     * )
     * )
     * )
     */
    public function registerTenant(Request $request)
    {
        // TODO: Implement SAAS client registration with admin verification
        return response()->json(['message' => 'Fitur registrasi tenant belum tersedia.'], 501);
    }

    /**
     * @OA\Post(
     * path="/api/core/auth/register-employee",
     * tags={"Core - Auth"},
     * summary="Register a new Employee",
     * description="Registers a new employee. Inherits tenant_id from the authenticated user.",
     * security={{"bearerAuth": {}}},
     * @OA\RequestBody(
     * required=true,
     * @OA\JsonContent(
     * required={"name", "email", "password", "outlet_ids"},
     * @OA\Property(property="name", type="string", example="Budi Kasir"),
     * @OA\Property(property="email", type="string", format="email", example="budi@kasirjagat.com"),
     * @OA\Property(property="password", type="string", format="password", example="secret123"),
     * @OA\Property(property="outlet_ids", type="array", @OA\Items(type="string", format="uuid"))
     * )
     * ),
     * @OA\Response(
     * response="201", description="Employee created successfully",
     * @OA\JsonContent(
     * @OA\Property(property="message", type="string", example="Karyawan berhasil didaftarkan."),
     * @OA\Property(property="data", type="object")
     * )
     * ),
     * @OA\Response(
     * response="500", description="Server Error",
     * @OA\JsonContent(@OA\Property(property="message", type="string", example="Gagal mendaftarkan karyawan."))
     * )
     * )
     */
    public function registerEmployee(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email',
            'password' => 'required|min:6',
            'outlet_ids' => 'required|array',
            'outlet_ids.*' => 'uuid|exists:outlets,id',
        ]);

        try {

            $user = User::create([
                'tenant_id' => auth()->user()->tenant_id,
                'name' => $validated['name'],
                'email' => $validated['email'],
                'password' => Hash::make($validated['password']),
                'role' => 'employee',
            ]);

            $user->accessibleOutlets()->attach($validated['outlet_ids']);
            $user->load('accessibleOutlets');

            return response()->json([
                'message' => 'Karyawan berhasil didaftarkan.',
                'data' => [
                    'user' => $user
                ]
            ], 201);
        }
        catch (\Exception $e) {
            Log::error('Register Employee Error: ' . $e->getMessage(), ['exception' => $e]);
            return response()->json(['message' => 'Gagal mendaftarkan karyawan: ' . $e->getMessage()], 500);
        }
    }

    /**
     * @OA\Get(
     * path="/api/core/employees",
     * tags={"Core - Auth"},
     * summary="Get List of Employees",
     * description="Returns a list of all employees for the current tenant.",
     * security={{"bearerAuth": {}}},
     * @OA\Response(
     * response="200", description="Successful operation",
     * @OA\JsonContent(@OA\Property(property="data", type="array", @OA\Items(type="object")))
     * )
     * )
     */
    public function index()
    {
        try {
            $employees = User::where('tenant_id', auth()->user()->tenant_id)
                ->where('role', 'employee')
                ->with('accessibleOutlets')
                ->get();

            return response()->json([
                'message' => 'Berhasil mengambil daftar karyawan.',
                'data' => $employees
            ]);
        } catch (\Exception $e) {
            Log::error('Get Employees Error: ' . $e->getMessage(), ['exception' => $e]);
            return response()->json(['message' => 'Gagal mengambil daftar karyawan: ' . $e->getMessage()], 500);
        }
    }

    public function checkStatus(Request $request)
    {
        try {
            if(Auth::guard('sanctum')->check()) {
                return response()->json([
                    'message' => 'Berhasil cek status login.',
                    'data' => [
                        'user' => auth()->user()
                    ]
                ], 200);
            }

            return response()->json(['message' => 'Token tidak valid atau telah kadaluwarsa'], 401);
        } catch (\Exception $e) {
            Log::error('Check Status Error: ' . $e->getMessage(), ['exception' => $e]);
            return response()->json(['message' => 'Gagal cek status login: ' . $e->getMessage()], 500);
        }
    }
}
