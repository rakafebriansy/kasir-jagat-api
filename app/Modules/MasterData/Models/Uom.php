<?php

namespace App\Modules\MasterData\Models;

use App\Modules\Core\Models\Tenant;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use App\Models\BaseModel as Model;

class Uom extends Model
{
    use HasUuids;

    protected $fillable = ['tenant_id', 'name', 'is_active'];

    public function tenant()
    {
        return $this->belongsTo(Tenant::class);
    }
}
