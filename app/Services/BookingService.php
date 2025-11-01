<?php

namespace App\Services;

use App\Models\Booking;
use DateTime;
use DateInterval;
use DatePeriod;

class BookingService
{
    /**
     * Generate all dates between "from" and "to" (inclusive)
     */
    public function getDatesInRange($from, $to)
    {
        $period = new DatePeriod(
            new DateTime($from),
            new DateInterval('P1D'),
            (new DateTime($to))->modify('+1 day') // include last day
        );

        $dates = [];
        foreach ($period as $dt) {
            $dates[] = $dt->format('Y-m-d');
        }

        return $dates;
    }

    /**
     * Calculate pricing details for a given category and date range
     *
     * Includes:
     *  - Base price calculation
     *  - Weekend surcharge (+20% for Fri/Sat)
     *  - 10% discount if stay >= 3 nights
     */
    public function calculatePrices($category, $from, $to)
    {
        $dates = $this->getDatesInRange($from, $to);
        $base_price = $category->base_price;
        $base_total = 0;
        $surcharge_total = 0;
        $per_day = [];

        foreach ($dates as $date) {
            $base_total += $base_price;

            // day of week (0 = Sunday, 6 = Saturday)
            $weekday = (int) date('w', strtotime($date));
            $isWeekend = ($weekday === 5 || $weekday === 6); // Friday/Saturday

            $surcharge = 0;
            $day_price = $base_price;

            if ($isWeekend) {
                $surcharge = (int) round($base_price * 0.20);
                $day_price += $surcharge;
                $surcharge_total += $surcharge;
            }

            $per_day[$date] = [
                'base' => $base_price,
                'surcharge' => $surcharge,
                'final' => $day_price,
            ];
        }

        $final_total = $base_total + $surcharge_total;
        $nights = count($dates);

        // Apply 10% discount if 3 or more consecutive nights
        $discount = 0;
        if ($nights >= 3) {
            $discount = (int) round($final_total * 0.10);
        }

        $final_total_after_discount = $final_total - $discount;

        return [
            'base_total'   => $base_total,
            'final_total'  => $final_total_after_discount,
            'discount'     => $discount,
            'per_day'      => $per_day,
            'nights'       => $nights,
        ];
    }

    /**
     * Check if a specific room category is available
     *
     * Each category can have up to 3 rooms per day.
     * Returns false if any day in the range is fully booked.
     */
    public function isCategoryAvailable($category_id, $from, $to)
    {
        $dates = $this->getDatesInRange($from, $to);

        foreach ($dates as $date) {
            $count = Booking::where('room_category_id', $category_id)
                ->whereDate('from_date', '<=', $date)
                ->whereDate('to_date', '>=', $date)
                ->count();

            if ($count >= 3) {
                return false; // fully booked for this date
            }
        }

        return true;
    }
}
