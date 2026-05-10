<?php

namespace App\Modules\MasterData\Models;

use App\Modules\Core\Models\Tenant;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use App\Models\BaseModel as Model;

class Category extends Model
{
    use HasUuids;

    protected $fillable = ['tenant_id', 'name', 'slug'];

    public function tenant()
    {
        return $this->belongsTo(Tenant::class);
    }

    public function items()
    {
        return $this->hasMany(Item::class);
    }
}
