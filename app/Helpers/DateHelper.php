<?php

namespace App\Helpers;

use Carbon\Carbon;

class DateHelper
{
    /**
     * Get date range corresponding to Bangladesh Today (00:00:00 to 23:59:59 Asia/Dhaka)
     */
    public static function getBdTodayRange(): array
    {
        $start = Carbon::now('Asia/Dhaka')->startOfDay();
        $end = Carbon::now('Asia/Dhaka')->endOfDay();
        return [$start, $end];
    }

    /**
     * Get date range corresponding to Bangladesh Yesterday
     */
    public static function getBdYesterdayRange(): array
    {
        $start = Carbon::now('Asia/Dhaka')->subDay()->startOfDay();
        $end = Carbon::now('Asia/Dhaka')->subDay()->endOfDay();
        return [$start, $end];
    }

    /**
     * Get date range corresponding to Bangladesh Last X Days
     */
    public static function getBdDaysRange(int $days): array
    {
        $start = Carbon::now('Asia/Dhaka')->subDays($days)->startOfDay();
        $end = Carbon::now('Asia/Dhaka')->endOfDay();
        return [$start, $end];
    }

    /**
     * Get date range corresponding to Bangladesh Current Month
     */
    public static function getBdThisMonthRange(): array
    {
        $start = Carbon::now('Asia/Dhaka')->startOfMonth();
        $end = Carbon::now('Asia/Dhaka')->endOfMonth();
        return [$start, $end];
    }

    /**
     * Get date range corresponding to Bangladesh Previous Month
     */
    public static function getBdLastMonthRange(): array
    {
        $start = Carbon::now('Asia/Dhaka')->subMonth()->startOfMonth();
        $end = Carbon::now('Asia/Dhaka')->subMonth()->endOfMonth();
        return [$start, $end];
    }

    /**
     * Get date range corresponding to Bangladesh Current Week (Monday to Sunday)
     */
    public static function getBdThisWeekRange(): array
    {
        $start = Carbon::now('Asia/Dhaka')->startOfWeek();
        $end = Carbon::now('Asia/Dhaka')->endOfWeek();
        return [$start, $end];
    }

    /**
     * Get date range corresponding to Bangladesh Previous Week
     */
    public static function getBdLastWeekRange(): array
    {
        $start = Carbon::now('Asia/Dhaka')->subWeek()->startOfWeek();
        $end = Carbon::now('Asia/Dhaka')->subWeek()->endOfWeek();
        return [$start, $end];
    }
}
