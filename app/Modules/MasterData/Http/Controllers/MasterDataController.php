<?php

namespace App\Modules\MasterData\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class MasterDataController extends Controller
{
    public function index(Request $request)
    {
        return response()->json([
            'message' => 'API Module MasterData Loaded Successfully',
            'data' => []
        ]);
    }
}