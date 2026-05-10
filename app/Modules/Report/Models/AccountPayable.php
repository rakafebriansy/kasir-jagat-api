<?php

namespace App\Modules\Report\Models;

use App\Modules\Core\Models\Tenant;
use App\Modules\Inventory\Models\StockInbound;
use App\Modules\Partner\Models\Supplier;
use App\Modules\Core\Models\Outlet;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use App\Models\BaseModel as Model;

/**
 * @OA\Schema(
 *     schema="AccountPayable",
 *     title="Account Payable",
 *     description="Account Payable model (Hutang)",
 *     @OA\Property(property="id", type="string", format="uuid"),
 *     @OA\Property(property="tenant_id", type="string", format="uuid"),
 *     @OA\Property(property="supplier_id", type="string", format="uuid"),
 *     @OA\Property(property="source_type", type="string", example="inbound"),
 *     @OA\Property(property="source_id", type="string", format="uuid"),
 *     @OA\Property(property="reference_number", type="string", example="INB-2026-0001", nullable=true),
 *     @OA\Property(property="total_amount", type="number", format="float", example=1000000),
 *     @OA\Property(property="amount_due", type="number", format="float", example=500000),
 *     @OA\Property(property="status", type="string", enum={"unpaid", "partial", "paid"}),
 *     @OA\Property(property="due_date", type="string", format="date", example="2026-04-30"),
 *     @OA\Property(property="created_at", type="string", format="date-time"),
 *     @OA\Property(property="updated_at", type="string", format="date-time")
 * )
 */
class AccountPayable extends Model
{
    use HasUuids;

    protected $fillable = [
        'tenant_id',
        'outlet_id',
        'supplier_id',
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

    public function outlet()
    {
        return $this->belongsTo(Outlet::class);
    }
}
