<?php

namespace App\Modules\Inventory\Models;

use App\Modules\Core\Models\Tenant;
use App\Modules\Core\Models\Outlet;
use App\Modules\MasterData\Models\Item;
use App\Modules\MasterData\Models\ItemVariant;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class StockHistory extends Model
{
    use HasUuids;

    protected $fillable = [
        'tenant_id',
        'outlet_id',
        'item_id',
        'item_variant_id',
        'item_name',
        'variant_name',
        'quantity_change',
        'reference_type',
        'reference_id',
        'cost_price',
        'date',
    ];

    protected $casts = [
        'quantity_change' => 'float',
        'cost_price' => 'float',
    ];

    public function tenant()
    {
        return $this->belongsTo(Tenant::class);
    }

    public function outlet()
    {
        return $this->belongsTo(Outlet::class);
    }

    public function item()
    {
        return $this->belongsTo(Item::class);
    }

    public function variant()
    {
        return $this->belongsTo(ItemVariant::class, 'item_variant_id');
    }
}
