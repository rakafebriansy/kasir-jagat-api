<?php

namespace App\Modules\Core\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

class DiagnosticMiddleware
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $authHeader = $request->header('Authorization');
        $user = auth()->user();

        Log::info('--- Diagnostic Auth Debug ---', [
            'URL'           => $request->fullUrl(),
            'Method'        => $request->method(),
            'HasAuthHeader' => !empty($authHeader),
            'AuthHeader'    => $authHeader ? substr($authHeader, 0, 15) . '...' : 'None',
            'IsAuth'        => auth()->check(),
            'User'          => $user ? ['id' => $user->id, 'email' => $user->email] : 'Guest'
        ]);

        return $next($request);
    }
}
