<?php

namespace App\Modules\Sales\Models;

use App\Models\User;
use App\Modules\Core\Models\Outlet;
use App\Modules\Core\Models\Tenant;
use App\Modules\Partner\Models\Customer;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use App\Models\BaseModel as Model;

/**
 * @OA\Schema(
 *     schema="SalesOrder",
 *     title="Sales Order",
 *     description="Sales Order model",
 *     @OA\Property(property="id", type="string", format="uuid"),
 *     @OA\Property(property="tenant_id", type="string", format="uuid"),
 *     @OA\Property(property="outlet_id", type="string", format="uuid"),
 *     @OA\Property(property="customer_id", type="string", format="uuid", nullable=true),
 *     @OA\Property(property="user_id", type="string", format="uuid"),
 *     @OA\Property(property="order_number", type="string", example="SO-2026-0001"),
 *     @OA\Property(property="date", type="string", format="date", example="2026-03-30"),
 *     @OA\Property(property="subtotal", type="number", format="float", example=100000),
 *     @OA\Property(property="discount_amount", type="number", format="float", example=5000),
 *     @OA\Property(
 *         property="additional_charges", 
 *         type="array", 
 *         @OA\Items(
 *             @OA\Property(property="name", type="string", example="Shipping"),
 *             @OA\Property(property="amount", type="number", example=10000)
 *         )
 *     ),
 *     @OA\Property(property="total_amount", type="number", format="float", example=95000),
 *     @OA\Property(property="payment_status", type="string", enum={"unpaid", "partial", "paid"}),
 *     @OA\Property(property="order_status", type="string", enum={"draft", "confirmed", "cancelled", "cancellation_requested"}),
 *     @OA\Property(property="source", type="string", enum={"pos", "manual"}),
 *     @OA\Property(property="created_at", type="string", format="date-time"),
 *     @OA\Property(property="updated_at", type="string", format="date-time")
 * )
 */
class SalesOrder extends Model
{
    use HasUuids;

    protected $fillable = [
        'tenant_id',
        'outlet_id',
        'customer_id',
        'user_id',
        'order_number',
        'subtotal',
        'discount_amount',
        'additional_charges',
        'total_amount',
        'cash_amount',
        'change_amount',
        'payment_status',
        'order_status',
        'source',
        'payment_method',
        'notes',
        'gross_profit',
    ];

    protected $casts = [
        'subtotal' => 'float',
        'discount_amount' => 'float',
        'additional_charges' => 'array',
        'total_amount' => 'float',
        'cash_amount' => 'float',
        'change_amount' => 'float',
        'gross_profit' => 'float',
    ];

    public function getCancellationReasonAttribute()
    {
        // Use property (not method) to leverage eager-loaded relationship
        $cancellation = $this->cancellations->sortByDesc('created_at')->first();
        return $cancellation ? $cancellation->reason : null;
    }

    public function tenant()
    {
        return $this->belongsTo(Tenant::class);
    }

    public function outlet()
    {
        return $this->belongsTo(Outlet::class);
    }

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function lines()
    {
        return $this->hasMany(SalesOrderLine::class);
    }

    public function payments()
    {
        return $this->hasMany(Payment::class);
    }

    public function cancellations()
    {
        return $this->hasMany(SaleCancellation::class);
    }


    public function receivable()
    {
        return $this->hasOne(\App\Modules\Report\Models\AccountReceivable::class, 'source_id')
            ->where('source_type', 'sales_order');
    }
}
