<?php

namespace App\Traits;

use Carbon\Carbon;

trait HasBdTimezone
{
    /**
     * Convert DB created_at timestamp string to Asia/Dhaka Carbon object for display.
     */
    public function getCreatedAtAttribute($value)
    {
        if (!$value) {
            return null;
        }

        if ($value instanceof Carbon) {
            return $value->copy()->setTimezone('Asia/Dhaka');
        }

        return Carbon::parse($value, 'Asia/Dhaka');
    }

    /**
     * Convert DB updated_at timestamp string to Asia/Dhaka Carbon object for display.
     */
    public function getUpdatedAtAttribute($value)
    {
        if (!$value) {
            return null;
        }

        if ($value instanceof Carbon) {
            return $value->copy()->setTimezone('Asia/Dhaka');
        }

        return Carbon::parse($value, 'Asia/Dhaka');
    }
}
