<?php

namespace App\Modules\Core\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use App\Models\BaseModel as Model;

class OutletUser extends Model
{
    use HasFactory;

    protected $guarded = ['id'];
}