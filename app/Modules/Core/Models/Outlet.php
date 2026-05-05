<?php

namespace App\Modules\Core\Models;

use App\Modules\Inventory\Models\Stock;
use App\Modules\Inventory\Models\StockAdjustment;
use App\Modules\Inventory\Models\StockInbound;
use App\Modules\Sales\Models\SalesOrder;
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
    protected $fillable = [
        'tenant_id', 
        'name', 
        'address', 
        'print_header', 
        'print_phone', 
        'print_footer',
        'is_tax_active',
        'tax_percentage'
    ];

    protected $casts = [
        'is_tax_active' => 'boolean',
        'tax_percentage' => 'float',
    ];

    public function tenant() 
    { 
        return $this->belongsTo(Tenant::class); 
    }
    public function stocks()
    {
        return $this->hasMany(Stock::class, 'outlet_id');
    }
    public function inbounds()
    {
        return $this->hasMany(StockInbound::class, 'outlet_id');
    }
    public function adjustments()
    {
        return $this->hasMany(StockAdjustment::class, 'outlet_id');
    }
    public function orders()
    {
        return $this->hasMany(SalesOrder::class, 'outlet_id');
    }
}