<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use DateTimeInterface;

class BaseModel extends Model
{
    /**
     * Prepare a date for array / JSON serialization.
     * We override this to return the server's local time (Asia/Jakarta)
     * without the 'Z' timezone suffix, so that the frontend always displays
     * the exact server time regardless of the user's device timezone.
     *
     * @param  \DateTimeInterface  $date
     * @return string
     */
    protected function serializeDate(DateTimeInterface $date)
    {
        return $date->format('Y-m-d H:i:s');
    }
}
