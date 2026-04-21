<?php

namespace App\Modules\Inventory\Models;

use App\Modules\Core\Models\Tenant;
use App\Modules\Core\Models\Outlet;
use App\Modules\MasterData\Models\Item;
use App\Modules\MasterData\Models\ItemVariant;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class Stock extends Model
{
    use HasUuids;

    protected $fillable = [
        'tenant_id',
        'outlet_id',
        'item_id',
        'item_variant_id',
        'quantity',
    ];

    protected $casts = [
        'quantity' => 'float',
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
