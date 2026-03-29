<?php

namespace App\Modules\Partner\Models;

use App\Modules\Core\Models\Tenant;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/**
 * @OA\Schema(
 * schema="Supplier",
 * title="Supplier Model",
 * description="Vendor or Distributor Entity",
 * @OA\Property(property="id", type="string", format="uuid", example="4c2deb4d-3b7d-4bad-9bdd-2b0d7b3dcb6d"),
 * @OA\Property(property="tenant_id", type="string", format="uuid"),
 * @OA\Property(property="name", type="string", example="PT Indofood Sukses Makmur"),
 * @OA\Property(property="contact_person", type="string", example="Pak Anton (Sales)"),
 * @OA\Property(property="payment_term_days", type="integer", example=30)
 * )
 */
class Supplier extends Model
{
    use HasUuids;

    protected $fillable = [
        'tenant_id', 'name', 'phone', 'email', 'address', 'contact_person',
    ];

    public function tenant()
    {
        return $this->belongsTo(Tenant::class);
    }
}