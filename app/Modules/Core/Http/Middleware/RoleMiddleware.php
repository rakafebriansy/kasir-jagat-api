<?php

namespace App\Modules\Core\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RoleMiddleware
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     * @param  string  $role
     */
    public function handle(Request $request, Closure $next, string $role): Response
    {
        $user = $request->user();

        if (!$user) {
            return response()->json([
                'message' => 'Unauthorized',
                'status' => 401
            ], 401);
        }

        // Map 'owner' to 'tenant' if provided as argument
        $requiredRole = $role === 'owner' ? 'tenant' : $role;
        $requiredRole = $role === 'kasir' ? 'employee' : $requiredRole;

        if ($user->role !== $requiredRole) {
            return response()->json([
                'message' => 'Forbidden: This action requires ' . $role . ' role',
                'status' => 403
            ], 403);
        }

        return $next($request);
    }
}
