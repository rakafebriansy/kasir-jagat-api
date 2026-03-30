<?php

namespace App\Modules\Report\Models;

use App\Modules\Core\Models\Tenant;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class ReportPayment extends Model
{
    use HasUuids;

    protected $fillable = [
        'tenant_id',
        'type', // payable, receivable
        'payable_id',
        'receivable_id',
        'payment_method',
        'amount',
        'payment_date',
        'notes',
    ];

    public function tenant()
    {
        return $this->belongsTo(Tenant::class);
    }

    public function payable()
    {
        return $this->belongsTo(AccountPayable::class, 'payable_id');
    }

    public function receivable()
    {
        return $this->belongsTo(AccountReceivable::class, 'receivable_id');
    }
}
