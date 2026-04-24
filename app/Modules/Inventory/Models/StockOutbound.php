<?php

namespace App\Modules\Inventory\Models;

use App\Modules\Core\Models\Tenant;
use App\Modules\Core\Models\Outlet;
use App\Modules\Partner\Models\Customer;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class StockOutbound extends Model
{
    use HasUuids;

    protected $fillable = [
        'tenant_id',
        'outlet_id',
        'customer_id',
        'reference_number',
        'outbound_date',
        'type',
        'notes',
    ];

    public function tenant()
    {
        return $this->belongsTo(Tenant::class);
    }

    public function outlet()
    {
        return $this->belongsTo(Outlet::class);
    }

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    public function lines()
    {
        return $this->hasMany(StockOutboundLine::class);
    }
}
