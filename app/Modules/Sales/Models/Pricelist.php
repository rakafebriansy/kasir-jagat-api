<?php

namespace App\Modules\Sales\Models;

use App\Modules\Core\Models\Tenant;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class Pricelist extends Model
{
    use HasUuids;

    protected $fillable = [
        'tenant_id',
        'name',
        'is_active',
    ];

    public function tenant()
    {
        return $this->belongsTo(Tenant::class);
    }

    public function items()
    {
        return $this->hasMany(PricelistItem::class);
    }
}
