<?php

namespace App\Modules\Sales\Models;

use App\Modules\Core\Models\Tenant;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use App\Models\BaseModel as Model;

/**
 * @OA\Schema(
 *     schema="Pricelist",
 *     title="Pricelist",
 *     description="Pricelist model",
 *     @OA\Property(property="id", type="string", format="uuid"),
 *     @OA\Property(property="tenant_id", type="string", format="uuid"),
 *     @OA\Property(property="name", type="string", example="Reseller Tier 1"),
 *     @OA\Property(property="is_active", type="boolean", example=true),
 *     @OA\Property(property="created_at", type="string", format="date-time"),
 *     @OA\Property(property="updated_at", type="string", format="date-time")
 * )
 */
class Pricelist extends Model
{
    use HasUuids;

    protected $fillable = [
        'tenant_id',
        'name',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function tenant()
    {
        return $this->belongsTo(Tenant::class);
    }

    public function items()
    {
        return $this->hasMany(PricelistItem::class);
    }

    public function customers()
    {
        return $this->hasMany(\App\Modules\Partner\Models\Customer::class);
    }
}
