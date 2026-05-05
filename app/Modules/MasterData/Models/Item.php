<?php

namespace App\Modules\MasterData\Models;

use App\Modules\Core\Models\Tenant;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class Item extends Model
{
    use HasUuids;

    protected $fillable = [
        'tenant_id', 
        'category_id', 
        'uom_id',
        'name', 
        'sku',
        'cost_price',
        'selling_price',
        'rack_location',
        'description', 
        'attributes',
        'is_active'
    ];

    protected $casts = [
        'cost_price' => 'double',
        'selling_price' => 'double',
        'attributes' => 'json',
        'is_active' => 'boolean'
    ];

    public function tenant()
    {
        return $this->belongsTo(Tenant::class);
    }

    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    public function uom()
    {
        return $this->belongsTo(Uom::class);
    }

    public function variants()
    {
        return $this->hasMany(ItemVariant::class);
    }
}
