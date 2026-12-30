<?php

namespace App\Services;

use App\Models\WageScheme;
use App\Models\WorkSchedule;
use Carbon\Carbon;

class DtrCalculatorService
{
    /**
     * Compute DTR metrics from actual check-in/out times against the assigned shift & wage scheme.
     *
     * Formulas (Specification Section 5):
     *   Late Minutes      = max(0, (Actual Time In - Scheduled Time In) - Grace Period Mins)
     *   Undertime Minutes = max(0, Scheduled Time Out - Actual Time Out)
     *   Regular Hours     = min(Standard Daily Hours, Actual Worked Hours - Break Hours)
     *   Overtime Hours    = max(0, Actual Worked Hours - Break Hours - Standard Daily Hours)
     *
     * @return array{regular_hrs: float, late_mins: int, undertime_mins: int, ot_hrs: float}
     */
    public function calculate(
        Carbon $actualIn,
        ?Carbon $actualOut,
        WorkSchedule $schedule,
        WageScheme $wageScheme,
        ?Carbon $logDate = null
    ): array {
        $date = ($logDate ?? $actualIn)->copy()->startOfDay();

        $scheduledIn = $this->combineDateTime($date, $schedule->time_in);
        $scheduledOut = $this->combineDateTime($date, $schedule->time_out);
        if ($scheduledOut->lessThanOrEqualTo($scheduledIn)) {
            $scheduledOut->addDay();
        }

        $graceMins = max(0, (int) $wageScheme->grace_mins);
        $minutesLateRaw = $actualIn->greaterThan($scheduledIn)
            ? (int) floor($scheduledIn->diffInSeconds($actualIn) / 60)
            : 0;
        $lateMins = max(0, $minutesLateRaw - $graceMins);

        if (! $actualOut) {
            return [
                'regular_hrs' => 0.00,
                'late_mins' => $lateMins,
                'undertime_mins' => 0,
                'ot_hrs' => 0.00,
            ];
        }

        $undertimeMins = $actualOut->lessThan($scheduledOut)
            ? (int) ceil($actualOut->diffInSeconds($scheduledOut) / 60)
            : 0;

        $standardDailyHours = $schedule->standardDailyHours();
        $breakHours = max(0, (int) $schedule->break_mins) / 60;

        $actualWorkedHours = max(0.0, $actualIn->diffInSeconds($actualOut) / 3600);
        // Apply full break deduction only if employee actually worked longer than the break duration
        $netWorkedHours = $actualWorkedHours > $breakHours
            ? ($actualWorkedHours - $breakHours)
            : 0.0;

        $regularHrs = min($standardDailyHours, $netWorkedHours);
        $otHrs = max(0.0, $netWorkedHours - $standardDailyHours);

        return [
            'regular_hrs' => round($regularHrs, 2),
            'late_mins' => $lateMins,
            'undertime_mins' => $undertimeMins,
            'ot_hrs' => round($otHrs, 2),
        ];
    }

    private function combineDateTime(Carbon $date, string $time): Carbon
    {
        $normalized = strlen($time) === 5 ? $time.':00' : $time;
        [$h, $m, $s] = array_map('intval', explode(':', $normalized));

        return $date->copy()->setTime($h, $m, $s);
    }
}
