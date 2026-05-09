<?php

namespace App\Modules\Inventory\Models;

use App\Modules\MasterData\Models\Item;
use App\Modules\MasterData\Models\ItemVariant;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class StockOutboundLine extends Model
{
    use HasUuids;

    protected $fillable = [
        'stock_outbound_id',
        'item_id',
        'item_variant_id',
        'item_name',
        'variant_name',
        'quantity',
        'price_unit',
    ];

    protected $casts = [
        'quantity' => 'float',
        'price_unit' => 'float',
    ];

    public function outbound()
    {
        return $this->belongsTo(StockOutbound::class, 'stock_outbound_id');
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
