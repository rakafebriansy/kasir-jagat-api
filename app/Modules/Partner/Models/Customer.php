<?php

namespace App\Modules\Partner\Models;

use App\Modules\Core\Models\Tenant;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/**
 * @OA\Schema(
 * schema="Customer",
 * title="Customer Model",
 * description="Client or Buyer Entity",
 * @OA\Property(property="id", type="string", format="uuid", example="3b2deb4d-3b7d-4bad-9bdd-2b0d7b3dcb6d"),
 * @OA\Property(property="tenant_id", type="string", format="uuid"),
 * @OA\Property(property="name", type="string", example="Toko Berkah Abadi"),
 * @OA\Property(property="phone", type="string", example="08123456789"),
 * @OA\Property(property="price_tier", type="string", example="reseller"),
 * @OA\Property(property="loyalty_points", type="integer", example=150)
 * )
 */
class Customer extends Model
{
    use HasUuids;

    protected $fillable = [
        'tenant_id', 'name', 'phone', 'email', 'address', 'pricelist_id',
    ];

    public function tenant()
    {
        return $this->belongsTo(Tenant::class);
    }

    public function pricelist()
    {
        return $this->belongsTo(\App\Modules\Sales\Models\Pricelist::class);
    }
}