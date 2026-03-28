<?php

namespace App\Http\Controllers;

use OpenApi\Annotations as OA;

/**
 * @OA\Info(
 * version="1.0.0",
 * title="Wholesale ERP API",
 * description="API Documentation for Multi-Outlet Wholesale System"
 * )
 * @OA\Server(
 * url="http://localhost:8000",
 * description="Localhost Server"
 * )
 * @OA\Components(
 * @OA\SecurityScheme(
 * securityScheme="bearerAuth",
 * type="http",
 * scheme="bearer"
 * )
 * )
 */
abstract class Controller
{
    //
}
