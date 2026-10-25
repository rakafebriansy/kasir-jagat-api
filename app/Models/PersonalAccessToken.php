<?php

namespace App\Models;

use Illuminate\Support\Facades\Cache;
use Laravel\Sanctum\PersonalAccessToken as SanctumPersonalAccessToken;

class PersonalAccessToken extends SanctumPersonalAccessToken
{
    /**
     * Override save to throttle last_used_at updates.
     *
     * By default, Sanctum updates last_used_at on EVERY authenticated request,
     * causing heavy write contention (lock wait timeouts) on shared hosting.
     * This limits the update to once per 5 minutes per token using cache.
     */
    public function save(array $options = [])
    {
        // Only throttle when the ONLY dirty attribute is last_used_at
        if ($this->isDirty('last_used_at') && count($this->getDirty()) === 1) {
            $cacheKey = 'sanctum_last_used_' . $this->getKey();

            if (Cache::has($cacheKey)) {
                // Already updated within the last 5 minutes — skip the DB write
                $this->syncOriginal();
                return true;
            }

            Cache::put($cacheKey, true, 300); // 5 minutes
        }

        return parent::save($options);
    }
}
