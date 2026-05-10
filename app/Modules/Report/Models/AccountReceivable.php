<?php

namespace App\Modules\Report\Models;

use App\Modules\Core\Models\Tenant;
use App\Modules\Partner\Models\Customer;
use App\Modules\Sales\Models\SalesOrder;
use App\Modules\Core\Models\Outlet;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use App\Models\BaseModel as Model;

/**
 * @OA\Schema(
 *     schema="AccountReceivable",
 *     title="Account Receivable",
 *     description="Account Receivable model (Piutang)",
 *     @OA\Property(property="id", type="string", format="uuid"),
 *     @OA\Property(property="tenant_id", type="string", format="uuid"),
 *     @OA\Property(property="customer_id", type="string", format="uuid"),
 *     @OA\Property(property="source_type", type="string", example="sales_order"),
 *     @OA\Property(property="source_id", type="string", format="uuid"),
 *     @OA\Property(property="reference_number", type="string", example="SO-2026-0001", nullable=true),
 *     @OA\Property(property="total_amount", type="number", format="float", example=500000),
 *     @OA\Property(property="amount_due", type="number", format="float", example=100000),
 *     @OA\Property(property="status", type="string", enum={"unpaid", "partial", "paid"}),
 *     @OA\Property(property="due_date", type="string", format="date", example="2026-04-14"),
 *     @OA\Property(property="created_at", type="string", format="date-time"),
 *     @OA\Property(property="updated_at", type="string", format="date-time")
 * )
 */
class AccountReceivable extends Model
{
    use HasUuids;

    protected $fillable = [
        'tenant_id',
        'outlet_id',
        'customer_id',
        'source_type',
        'source_id',
        'reference_number',
        'total_amount',
        'amount_due',
        'status',
        'due_date',
        'notes',
    ];

    protected $casts = [
        'total_amount' => 'float',
        'amount_due' => 'float',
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

    public function outlet()
    {
        return $this->belongsTo(Outlet::class);
    }
}
