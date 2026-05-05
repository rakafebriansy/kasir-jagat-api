<?php

namespace App\Modules\Inventory\Models;

use App\Modules\Core\Models\Tenant;
use App\Modules\Core\Models\Outlet;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class StockAdjustment extends Model
{
    use HasUuids;

    protected $fillable = [
        'tenant_id',
        'outlet_id',
        'adjustment_date',
        'reason',
        'notes',
        'subtotal',
        'tax_percentage',
        'tax_amount',
        'total_amount',
    ];

    public function tenant()
    {
        return $this->belongsTo(Tenant::class);
    }

    public function outlet()
    {
        return $this->belongsTo(Outlet::class);
    }

    public function lines()
    {
        return $this->hasMany(StockAdjustmentLine::class);
    }
}
