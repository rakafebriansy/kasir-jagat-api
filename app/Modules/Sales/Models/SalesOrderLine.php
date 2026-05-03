<?php

namespace App\Modules\Sales\Models;

use App\Modules\MasterData\Models\Item;
use App\Modules\MasterData\Models\ItemVariant;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class SalesOrderLine extends Model
{
    use HasUuids;

    protected $fillable = [
        'sales_order_id',
        'item_id',
        'item_variant_id',
        'item_name',
        'variant_name',
        'quantity',
        'price_unit',
        'cost_price',
        'discount_amount',
        'total_price',
    ];

    protected $casts = [
        'quantity' => 'float',
        'price_unit' => 'float',
        'cost_price' => 'float',
        'discount_amount' => 'float',
        'total_price' => 'float',
    ];

    public function order()
    {
        return $this->belongsTo(SalesOrder::class, 'sales_order_id');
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
