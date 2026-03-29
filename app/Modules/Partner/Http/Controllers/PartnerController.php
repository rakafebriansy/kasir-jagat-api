<?php

namespace App\Modules\Partner\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class PartnerController extends Controller
{
    public function index(Request $request)
    {
        return response()->json([
            'message' => 'API Module Partner Loaded Successfully',
            'data' => []
        ]);
    }
}