<?php

namespace App\Modules\MasterData\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class ItemVariant extends Model
{
    use HasUuids;

    protected $fillable = [
        'item_id',
        'uom_id',
        'sku',
        'name',
        'cost_price',
        'selling_price',
        'attributes',
        'is_active'
    ];

    protected $casts = [
        'attributes' => 'json',
        'cost_price' => 'double',
        'selling_price' => 'double',
        'is_active' => 'boolean'
    ];

    public function item()
    {
        return $this->belongsTo(Item::class);
    }

    public function uom()
    {
        return $this->belongsTo(Uom::class);
    }
}
