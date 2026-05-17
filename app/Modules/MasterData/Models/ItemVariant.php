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
        'selling_price',
        'is_active'
    ];

    protected $casts = [
        'selling_price' => 'double',
        'is_active' => 'boolean'
    ];

    public function item()
    {
        return $this->belongsTo(Item::class);
    }
}
