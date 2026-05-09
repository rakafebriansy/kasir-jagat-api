<?php

namespace App\Modules\Core\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class PermissionMiddleware
{
    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure  $next
     * @param  string  $module
     * @param  string  $action
     * @return \Symfony\Component\HttpFoundation\Response
     */
    public function handle(Request $request, Closure $next, string $module, string $action): Response
    {
        $user = $request->user();

        if (!$user) {
            return response()->json([
                'message' => 'Unauthorized',
                'status' => 401
            ], 401);
        }

        // Owners (tenant) have all permissions
        if ($user->role === 'tenant') {
            return $next($request);
        }

        // Check if employee has the specific permission
        $permissions = $user->permissions ?? [];
        
        if (isset($permissions[$module]) && in_array($action, $permissions[$module])) {
            return $next($request);
        }

        return response()->json([
            'message' => "Forbidden: You don't have permission to {$action} in {$module}.",
            'status' => 403
        ], 403);
    }
}
