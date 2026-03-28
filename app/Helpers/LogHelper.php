<?php

namespace App\Helpers;

use App\Modules\Core\Models\Log;
use Illuminate\Support\Facades\Request;
use Illuminate\Support\Facades\Auth;

class LogHelper
{
    public static function write(string $module, string $action, ?string $description = null, ?int $userId = null)
    {
        $userId ??= optional(Auth::user())->id;

        return Log::create([
            'user_id'     => $userId,
            'module'      => $module,
            'action'      => $action,
            'description' => $description,
            'ip_address'  => Request::ip(),
            'user_agent'  => Request::userAgent(),
        ]);
    }
}
