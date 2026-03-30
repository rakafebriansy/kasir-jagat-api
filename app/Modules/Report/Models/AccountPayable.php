<?php

namespace App\Modules\Report\Models;

use App\Modules\Core\Models\Tenant;
use App\Modules\Inventory\Models\StockInbound;
use App\Modules\Partner\Models\Supplier;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class AccountPayable extends Model
{
    use HasUuids;

    protected $fillable = [
        'tenant_id',
        'supplier_id',
        'source_type',
        'source_id',
        'reference_number',
        'total_amount',
        'amount_due',
        'status',
        'due_date',
    ];

    public function tenant()
    {
        return $this->belongsTo(Tenant::class);
    }

    public function supplier()
    {
        return $this->belongsTo(Supplier::class);
    }

    public function source()
    {
        return $this->belongsTo(StockInbound::class, 'source_id');
    }

    public function payments()
    {
        return $this->hasMany(ReportPayment::class, 'payable_id');
    }
}
