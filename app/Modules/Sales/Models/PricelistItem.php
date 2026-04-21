<?php

namespace App\Modules\Sales\Models;

use App\Modules\MasterData\Models\Item;
use App\Modules\MasterData\Models\ItemVariant;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class PricelistItem extends Model
{
    use HasUuids;

    protected $fillable = [
        'pricelist_id',
        'item_id',
        'item_variant_id',
        'price',
    ];

    protected $casts = [
        'price' => 'float',
    ];

    public function pricelist()
    {
        return $this->belongsTo(Pricelist::class);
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
