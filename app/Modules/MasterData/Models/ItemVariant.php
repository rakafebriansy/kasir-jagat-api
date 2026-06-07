<?php

namespace App\Modules\MasterData\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use App\Models\BaseModel as Model;

class ItemVariant extends Model
{
    use HasUuids;

    protected $fillable = [
        'item_id',
        'name',
        'price_tiers',
        'is_active'
    ];

    protected $casts = [
        'price_tiers' => 'array',
        'is_active' => 'boolean'
    ];

    public function item()
    {
        return $this->belongsTo(Item::class);
    }
}
