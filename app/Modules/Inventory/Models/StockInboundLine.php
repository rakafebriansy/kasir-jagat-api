<?php

namespace App\Modules\Inventory\Models;

use App\Modules\MasterData\Models\Item;
use App\Modules\MasterData\Models\ItemVariant;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class StockInboundLine extends Model
{
    use HasUuids;

    protected $fillable = [
        'stock_inbound_id',
        'item_id',
        'item_variant_id',
        'item_name',
        'variant_name',
        'quantity',
        'cost_price',
    ];

    protected $casts = [
        'quantity' => 'float',
        'cost_price' => 'float',
    ];

    public function inbound()
    {
        return $this->belongsTo(StockInbound::class, 'stock_inbound_id');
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
