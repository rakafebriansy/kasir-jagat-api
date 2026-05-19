<?php

namespace App\Modules\Core\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use App\Models\BaseModel as Model;
use OpenApi\Annotations as OA;

/**
 * @OA\Schema(
 * schema="Tenant",
 * title="Tenant Model",
 * description="Company Entity",
 * @OA\Property(property="id", type="string", format="uuid", example="9b1deb4d-3b7d-4bad-9bdd-2b0d7b3dcb6d"),
 * @OA\Property(property="name", type="string", example="PT Grosir Nusantara"),
 * @OA\Property(property="is_active", type="boolean", example=true)
 * )
 */
class Tenant extends Model
{
    use HasUuids; 
    protected $fillable = ['name', 'is_active'];
    protected $casts = ['is_active' => 'boolean'];

    public function outlets() 
    { 
        return $this->hasMany(Outlet::class); 
    }

    public function user()
    {
        return $this->hasOne(\App\Models\User::class);
    }
}