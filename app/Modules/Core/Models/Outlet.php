<?php

namespace App\Modules\Core\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use OpenApi\Annotations as OA;

/**
 * @OA\Schema(
 * schema="Outlet",
 * title="Outlet Model",
 * description="Physical Branch Entity",
 * @OA\Property(property="id", type="string", format="uuid", example="1c2deb4d-3b7d-4bad-9bdd-2b0d7b3dcb6d"),
 * @OA\Property(property="tenant_id", type="string", format="uuid", example="9b1deb4d-3b7d-4bad-9bdd-2b0d7b3dcb6d"),
 * @OA\Property(property="name", type="string", example="North Branch"),
 * @OA\Property(property="address", type="string", example="123 Wholesale St")
 * )
 */
class Outlet extends Model
{
    use HasUuids; 
    protected $fillable = ['tenant_id', 'name', 'address'];
    public function tenant() 
    { 
        return $this->belongsTo(Tenant::class); 
    }
}