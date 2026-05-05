<?php

namespace App\Modules\Inventory\Models;

use App\Modules\Core\Models\Tenant;
use App\Modules\Core\Models\Outlet;
use App\Modules\Partner\Models\Supplier;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class StockInbound extends Model
{
    use HasUuids;

    protected $fillable = [
        'tenant_id',
        'outlet_id',
        'supplier_id',
        'reference_number',
        'inbound_date',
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

    public function supplier()
    {
        return $this->belongsTo(Supplier::class);
    }

    public function lines()
    {
        return $this->hasMany(StockInboundLine::class);
    }
}
