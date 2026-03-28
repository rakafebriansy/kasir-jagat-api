<?php

namespace App\Modules\Core\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class CoreController extends Controller
{
    public function index(Request $request)
    {
        return response()->json([
            'message' => 'API Module Core Loaded Successfully',
            'data' => []
        ]);
    }
}