<?php

namespace App\Support;

use Carbon\CarbonInterface;

final class WorkingDays
{
    public static function deadline(CarbonInterface $received, int $days = 5): CarbonInterface
    {
        $workingDays = array_values(array_intersect(range(0, 6), config('institution.working_days', [0, 1, 2, 3, 4])));
        if (!$workingDays) $workingDays = [0, 1, 2, 3, 4];
        $deadline = $received->copy()->timezone(config('institution.business_timezone', 'Asia/Baghdad'));
        while ($days > 0) {
            $deadline = $deadline->addDay();
            if (in_array($deadline->dayOfWeek, $workingDays, true)) $days--;
        }
        return $deadline->timezone($received->getTimezone());
    }
}
