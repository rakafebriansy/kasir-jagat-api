<?php

namespace App\Modules\Report\Models;

use App\Modules\Core\Models\Tenant;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class ReportExport extends Model
{
    use HasUuids;

    protected $fillable = [
        'tenant_id',
        'file_name',
        'file_path',
        'file_type',
        'expires_at',
    ];

    public function tenant()
    {
        return $this->belongsTo(Tenant::class);
    }
}
