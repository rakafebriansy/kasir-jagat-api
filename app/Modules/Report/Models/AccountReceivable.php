<?php

namespace App\Modules\Report\Models;

use App\Modules\Core\Models\Tenant;
use App\Modules\Partner\Models\Customer;
use App\Modules\Sales\Models\SalesOrder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class AccountReceivable extends Model
{
    use HasUuids;

    protected $fillable = [
        'tenant_id',
        'customer_id',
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

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    public function source()
    {
        return $this->belongsTo(SalesOrder::class, 'source_id');
    }

    public function payments()
    {
        return $this->hasMany(ReportPayment::class, 'receivable_id');
    }
}
