<?php

namespace App\Modules\Report\Models;

use App\Modules\Core\Models\Tenant;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/**
 * @OA\Schema(
 *     schema="ReportPayment",
 *     title="Report Payment",
 *     description="Report Payment model for A/P and A/R settlement",
 *     @OA\Property(property="id", type="string", format="uuid"),
 *     @OA\Property(property="tenant_id", type="string", format="uuid"),
 *     @OA\Property(property="type", type="string", enum={"payable", "receivable"}),
 *     @OA\Property(property="payable_id", type="string", format="uuid", nullable=true),
 *     @OA\Property(property="receivable_id", type="string", format="uuid", nullable=true),
 *     @OA\Property(property="payment_method", type="string", example="cash"),
 *     @OA\Property(property="amount", type="number", format="float", example=500000),
 *     @OA\Property(property="payment_date", type="string", format="date", example="2026-03-30"),
 *     @OA\Property(property="notes", type="string", nullable=true),
 *     @OA\Property(property="created_at", type="string", format="date-time"),
 *     @OA\Property(property="updated_at", type="string", format="date-time")
 * )
 */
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

    protected $casts = [
        'amount' => 'float',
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
