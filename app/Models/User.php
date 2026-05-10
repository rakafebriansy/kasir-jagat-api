<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Modules\Core\Models\Outlet;
use App\Modules\Core\Models\Tenant;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

/**
 * @OA\Schema(
 * schema="User",
 * title="User Model",
 * description="Employee or Owner Entity",
 * @OA\Property(property="id", type="string", format="uuid", example="550e8400-e29b-41d4-a716-446655440000"),
 * @OA\Property(property="tenant_id", type="string", format="uuid", example="9b1deb4d-3b7d-4bad-9bdd-2b0d7b3dcb6d"),
 * @OA\Property(property="name", type="string", example="Budi Cashier"),
 * @OA\Property(property="email", type="string", example="budi@grosir.com"),
 * @OA\Property(property="role", type="string", enum={"tenant", "employee"}, example="tenant")
 * )
 */
class User extends Authenticatable
{
    use HasApiTokens, HasUuids, Notifiable, HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'tenant_id',
        'name',
        'username',
        'email',
        'password',
        'role',
        'permissions',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'permissions' => 'array',
        ];
    }

    public function tenant() { 
        return $this->belongsTo(Tenant::class); 
    }
    
    public function accessibleOutlets() { 
        return $this->belongsToMany(Outlet::class, 'outlet_users'); 
    }

    /**
     * Prepare a date for array / JSON serialization.
     * We override this to return the server's local time (Asia/Jakarta)
     * without the 'Z' timezone suffix.
     *
     * @param  \DateTimeInterface  $date
     * @return string
     */
    protected function serializeDate(\DateTimeInterface $date)
    {
        return $date->format('Y-m-d H:i:s');
    }
}
