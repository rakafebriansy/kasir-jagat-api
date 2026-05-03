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
    public function handle(Request $request, Closure $next, ...$roles): Response
    {
        $user = $request->user();

        if (!$user) {
            return response()->json([
                'message' => 'Unauthorized',
                'status' => 401
            ], 401);
        }

        foreach ($roles as $role) {
            // Map aliases
            $requiredRole = $role === 'owner' ? 'tenant' : $role;
            $requiredRole = $role === 'kasir' ? 'employee' : $requiredRole;

            if ($user->role === $requiredRole) {
                return $next($request);
            }
        }

        return response()->json([
            'message' => 'Forbidden: This action requires one of the following roles: ' . implode(', ', $roles),
            'status' => 403
        ], 403);
    }
}
