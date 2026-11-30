<?php

namespace App\Modules\Backup\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureBackupAuthenticated
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! session('backup_authenticated')) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Unauthenticated.'], 401);
            }

            return redirect()->route('backup.index');
        }

        return $next($request);
    }
}
