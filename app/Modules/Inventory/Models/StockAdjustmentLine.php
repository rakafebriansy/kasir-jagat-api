<?php

namespace App\Modules\Inventory\Models;

use App\Modules\MasterData\Models\Item;
use App\Modules\MasterData\Models\ItemVariant;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class StockAdjustmentLine extends Model
{
    use HasUuids;

    protected $fillable = [
        'stock_adjustment_id',
        'item_id',
        'item_variant_id',
        'item_name',
        'variant_name',
        'prev_quantity',
        'checked_quantity',
        'variance',
        'cost_price',
        'subtotal',
    ];

    protected $casts = [
        'prev_quantity' => 'float',
        'checked_quantity' => 'float',
        'variance' => 'float',
        'cost_price' => 'float',
        'subtotal' => 'float',
    ];

    public function adjustment()
    {
        return $this->belongsTo(StockAdjustment::class, 'stock_adjustment_id');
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
