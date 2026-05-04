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
     * required={"username", "password"},
     * @OA\Property(property="username", type="string", example="budikasir"),
     * @OA\Property(property="password", type="string", format="password", example="password123")
     * )
     * ),
     * @OA\Response(
     * response="200", description="Login successful",
     * @OA\JsonContent(
     * @OA\Property(property="message", type="string", example="Login berhasil."),
     * @OA\Property(property="token", type="string"),
     * @OA\Property(property="user", type="object", description="User details with outlets")
     * )
     * ),
     * @OA\Response(
     * response="401", description="Invalid credentials",
     * @OA\JsonContent(@OA\Property(property="message", type="string", example="Username atau kata sandi salah."))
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
            'username' => 'required|string',
            'password' => 'required',
        ]);

        $user = User::where('username', $request->username)->first();

        if (!$user || !Hash::check($request->password, $user->password)) {
            return response()->json(['message' => 'Username atau kata sandi salah.'], 401);
        }

        try {
            $token = $user->createToken('kasir-jagat-auth-token')->plainTextToken;

            if ($user->role === 'tenant') {
                $user->load('tenant.outlets');
                $user->setAttribute('outlets', $user->tenant->outlets);
            } else {
                $user->load('accessibleOutlets');
                $user->setAttribute('outlets', $user->accessibleOutlets);
            }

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
     * required={"name", "username", "password"},
     * @OA\Property(property="name", type="string", example="Budi Kasir"),
     * @OA\Property(property="username", type="string", example="budikasir"),
     * @OA\Property(property="email", type="string", format="email", example="budi@kasirjagat.com"),
     * @OA\Property(property="password", type="string", format="password", example="secret123"),
     * @OA\Property(property="outlet_ids", type="array", @OA\Items(type="string", format="uuid"), nullable=true)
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
            'username' => 'required|string|max:255|unique:users,username',
            'email' => 'nullable|email|unique:users,email',
            'password' => 'required|min:6',
            'outlet_ids' => 'nullable|array',
            'outlet_ids.*' => 'uuid|exists:outlets,id',
            'outlets' => 'nullable|array', // Alias
            'permissions' => 'nullable|array',
        ]);

        try {

            $user = User::create([
                'tenant_id' => auth()->user()->tenant_id,
                'name' => $validated['name'],
                'username' => $validated['username'],
                'email' => $validated['email'] ?? null,
                'password' => Hash::make($validated['password']),
                'role' => 'employee',
                'permissions' => $validated['permissions'] ?? null,
            ]);

            $newOutlets = $validated['outlet_ids'] ?? $validated['outlets'] ?? [];
            if (!empty($newOutlets)) {
                $user->accessibleOutlets()->attach($newOutlets);
            }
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
                $user = auth()->user();
                if ($user->role === 'tenant') {
                    $user->load('tenant.outlets');
                    $user->setAttribute('outlets', $user->tenant->outlets);
                } else {
                    $user->load('accessibleOutlets');
                    $user->setAttribute('outlets', $user->accessibleOutlets);
                }

                return response()->json([
                    'message' => 'Berhasil cek status login.',
                    'data' => [
                        'user' => $user
                    ]
                ], 200);
            }

            return response()->json(['message' => 'Token tidak valid atau telah kadaluwarsa'], 401);
        } catch (\Exception $e) {
            Log::error('Check Status Error: ' . $e->getMessage(), ['exception' => $e]);
            return response()->json(['message' => 'Gagal cek status login: ' . $e->getMessage()], 500);
        }
    }

    /**
     * @OA\Put(
     * path="/api/core/employees/{id}",
     * tags={"Core - Auth"},
     * summary="Update an Employee",
     * description="Updates employee details like name, email, and accessible outlets.",
     * security={{"bearerAuth": {}}},
     * @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="string", format="uuid")),
     * @OA\RequestBody(
     * required=true,
     * @OA\JsonContent(
     * @OA\Property(property="name", type="string", example="Budi Kasir Baru"),
     * @OA\Property(property="username", type="string"),
     * @OA\Property(property="email", type="string", format="email"),
     * @OA\Property(property="password", type="string", format="password"),
     * @OA\Property(property="outlet_ids", type="array", @OA\Items(type="string", format="uuid"), nullable=true)
     * )
     * ),
     * @OA\Response(response="200", description="Employee updated successfully"),
     * @OA\Response(response="404", description="Not Found"),
     * @OA\Response(response="500", description="Server Error")
     * )
     */
    public function update(Request $request, $id)
    {
        $validated = $request->validate([
            'name' => 'sometimes|required|string|max:255',
            'username' => 'sometimes|required|string|max:255|unique:users,username,' . $id,
            'email' => 'sometimes|nullable|email|unique:users,email,' . $id,
            'password' => 'sometimes|nullable|min:6',
            'outlet_ids' => 'nullable|array',
            'outlet_ids.*' => 'uuid|exists:outlets,id',
            'outlets' => 'nullable|array', // Alias for outlet_ids
            'permissions' => 'nullable|array',
        ]);

        try {
            $employee = User::where('tenant_id', auth()->user()->tenant_id)
                ->where('role', 'employee')
                ->where('id', $id)
                ->firstOrFail();

            if (isset($validated['name'])) $employee->name = $validated['name'];
            if (isset($validated['username'])) $employee->username = $validated['username'];
            if (isset($validated['email'])) $employee->email = $validated['email'];
            if (isset($validated['password']) && $validated['password']) {
                $employee->password = Hash::make($validated['password']);
            }
            if ($request->has('permissions')) {
                $employee->permissions = $validated['permissions'];
            }
            $employee->save();

            // Handle outlet synchronization (supports both outlet_ids and outlets)
            $newOutlets = $validated['outlet_ids'] ?? $validated['outlets'] ?? null;
            
            if ($request->has('outlet_ids') || $request->has('outlets')) {
                Log::info('Syncing outlets for employee ' . $id, ['outlets' => $newOutlets]);
                $employee->accessibleOutlets()->sync($newOutlets ?? []);
            }

            return response()->json([
                'message' => 'Data karyawan berhasil diperbarui.',
                'data' => $employee->load('accessibleOutlets')
            ]);
        } catch (\Exception $e) {
            Log::error('Update Employee Error: ' . $e->getMessage(), ['exception' => $e]);
            return response()->json(['message' => 'Gagal memperbarui data karyawan: ' . $e->getMessage()], 500);
        }
    }

    /**
     * @OA\Delete(
     * path="/api/core/employees/{id}",
     * tags={"Core - Auth"},
     * summary="Delete an Employee",
     * description="Deletes an employee account. Only employees of the same tenant can be deleted.",
     * security={{"bearerAuth": {}}},
     * @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="string", format="uuid")),
     * @OA\Response(
     * response="200", description="Employee deleted successfully",
     * @OA\JsonContent(@OA\Property(property="message", type="string", example="Karyawan berhasil dihapus."))
     * ),
     * @OA\Response(response="404", description="Not Found"),
     * @OA\Response(response="500", description="Server Error")
     * )
     */
    public function destroy($id)
    {
        try {
            $employee = User::where('tenant_id', auth()->user()->tenant_id)
                ->where('role', 'employee')
                ->where('id', $id)
                ->firstOrFail();

            // Detach outlets before deleting
            $employee->accessibleOutlets()->detach();
            $employee->delete();

            return response()->json([
                'message' => 'Karyawan berhasil dihapus.'
            ]);
        } catch (\Exception $e) {
            Log::error('Delete Employee Error: ' . $e->getMessage(), ['exception' => $e]);
            return response()->json(['message' => 'Gagal menghapus karyawan: ' . $e->getMessage()], 500);
        }
    }

    /**
     * @OA\Post(
     *     path="/api/core/auth/password/request-otp",
     *     summary="Request OTP for password change (Owner only)",
     *     tags={"Core - Auth"},
     *     security={{"bearerAuth": {}}},
     *     @OA\Response(response="200", description="OTP Sent")
     * )
     */
    public function requestPasswordOtp(Request $request)
    {
        $user = auth()->user();
        
        if ($user->role !== 'tenant') {
            return response()->json(['message' => 'Hanya owner yang dapat melakukan aksi ini.'], 403);
        }

        if (empty($user->email)) {
            return response()->json(['message' => 'Email owner belum terdaftar. Silakan hubungi support.'], 400);
        }

        $otp = str_pad(rand(0, 999999), 6, '0', STR_PAD_LEFT);
        $cacheKey = 'password_reset_otp_' . $user->id;
        \Illuminate\Support\Facades\Cache::put($cacheKey, $otp, now()->addMinutes(15));

        try {
            \Illuminate\Support\Facades\Mail::raw(
                "Halo {$user->name},\n\nAnda telah meminta perubahan kata sandi untuk akun Kasir Jagat Anda.\n\nKode OTP Anda adalah: {$otp}\n\nKode ini berlaku selama 15 menit. Jika Anda tidak merasa melakukan permintaan ini, segera amankan akun Anda.", 
                function ($message) use ($user) {
                    $message->to($user->email)
                            ->subject('OTP Perubahan Kata Sandi - Kasir Jagat');
                }
            );
        } catch (\Exception $e) {
            Log::error('Failed to send Password OTP email: ' . $e->getMessage());
            return response()->json(['message' => 'Gagal mengirim email OTP.'], 500);
        }

        return response()->json(['message' => 'Kode OTP telah dikirim ke email Anda.']);
    }

    /**
     * @OA\Post(
     *     path="/api/core/auth/password/verify-otp",
     *     summary="Verify OTP for password change (Owner only)",
     *     tags={"Core - Auth"},
     *     security={{"bearerAuth": {}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"otp"},
     *             @OA\Property(property="otp", type="string", example="123456")
     *         )
     *     ),
     *     @OA\Response(response="200", description="OTP Verified")
     * )
     */
    public function verifyPasswordOtp(Request $request)
    {
        $request->validate(['otp' => 'required|string|size:6']);
        $user = auth()->user();
        
        $cacheKey = 'password_reset_otp_' . $user->id;
        $storedOtp = \Illuminate\Support\Facades\Cache::get($cacheKey);

        if (!$storedOtp || $storedOtp !== $request->otp) {
            return response()->json(['message' => 'Kode OTP tidak valid atau sudah kedaluwarsa.'], 400);
        }

        // Generate a temporary verification token to use in the final reset call
        $verifyToken = \Illuminate\Support\Str::random(60);
        \Illuminate\Support\Facades\Cache::put('password_reset_verified_' . $user->id, $verifyToken, now()->addMinutes(10));
        \Illuminate\Support\Facades\Cache::forget($cacheKey);

        return response()->json([
            'message' => 'OTP berhasil diverifikasi.',
            'data' => ['token' => $verifyToken]
        ]);
    }

    /**
     * @OA\Post(
     *     path="/api/core/auth/password/reset",
     *     summary="Reset password after OTP verification (Owner only)",
     *     tags={"Core - Auth"},
     *     security={{"bearerAuth": {}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"password", "password_confirmation", "token"},
     *             @OA\Property(property="password", type="string", format="password"),
     *             @OA\Property(property="password_confirmation", type="string", format="password"),
     *             @OA\Property(property="token", type="string")
     *         )
     *     ),
     *     @OA\Response(response="200", description="Password Changed")
     * )
     */
    public function resetPassword(Request $request)
    {
        $validated = $request->validate([
            'password' => 'required|string|min:6|confirmed',
            'token' => 'required|string'
        ]);

        $user = auth()->user();
        $cacheKey = 'password_reset_verified_' . $user->id;
        $storedToken = \Illuminate\Support\Facades\Cache::get($cacheKey);

        if (!$storedToken || $storedToken !== $request->token) {
            return response()->json(['message' => 'Sesi verifikasi tidak valid atau telah berakhir.'], 400);
        }

        $user->password = Hash::make($validated['password']);
        $user->save();

        \Illuminate\Support\Facades\Cache::forget($cacheKey);

        return response()->json(['message' => 'Kata sandi berhasil diubah.']);
    }
    /**
     * @OA\Put(
     * path="/api/core/auth/profile",
     * tags={"Core - Auth"},
     * summary="Update Authenticated User Profile",
     * description="Updates the name and email of the currently authenticated user.",
     * security={{"bearerAuth": {}}},
     * @OA\RequestBody(
     * required=true,
     * @OA\JsonContent(
     * @OA\Property(property="name", type="string", example="Nama Baru"),
     * @OA\Property(property="email", type="string", format="email", example="emailbaru@example.com")
     * )
     * ),
     * @OA\Response(
     * response="200", description="Profile updated successfully",
     * @OA\JsonContent(
     * @OA\Property(property="message", type="string", example="Profil berhasil diperbarui."),
     * @OA\Property(property="data", ref="#/components/schemas/User")
     * )
     * ),
     * @OA\Response(response="500", description="Server Error")
     * )
     */
    public function updateProfile(Request $request)
    {
        $user = auth()->user();
        
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'nullable|email|unique:users,email,' . $user->id,
        ]);

        try {
            $user->name = $validated['name'];
            $user->email = $validated['email'] ?? null;
            $user->save();

            return response()->json([
                'message' => 'Profil berhasil diperbarui.',
                'data' => $user
            ]);
        } catch (\Exception $e) {
            Log::error('Update Profile Error: ' . $e->getMessage(), ['exception' => $e]);
            return response()->json(['message' => 'Gagal memperbarui profil: ' . $e->getMessage()], 500);
        }
    }
}
