<?php

namespace App\Services;

use App\Models\AttendanceLog;
use App\Models\AuditLog;
use App\Models\Employee;
use App\Models\PayrollPeriod;
use App\Models\PayrollRecord;
use App\Models\WageScheme;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class PayrollEngineService
{
    public const MONTHLY_WORKING_DAYS = 22.0;

    /**
     * Compute and persist payroll records for all active employees in the period.
     * Enforces BR-03 (valid wage_scheme_id), BR-04 (cutoff locking), and NFR-04 (DB transactions).
     *
     * @return Collection<int, PayrollRecord>
     */
    public function generate(PayrollPeriod $period): Collection
    {
        if ($period->isLocked()) {
            throw new RuntimeException('This payroll period is locked and cannot be recalculated (BR-04).');
        }

        return DB::transaction(function () use ($period) {
            $employees = Employee::withoutGlobalScope('store_tenant')
                ->with([
                    'wageScheme' => fn ($q) => $q->withoutGlobalScope('store_tenant'),
                    'workSchedule' => fn ($q) => $q->withoutGlobalScope('store_tenant'),
                ])
                ->where('store_id', $period->store_id)
                ->where('status', 'active')
                ->orderBy('employee_code')
                ->get();

            if ($employees->isEmpty()) {
                throw new RuntimeException('No active employees found for this store.');
            }

            // BR-03: Every active employee must be linked to a valid wage scheme belonging to this store.
            foreach ($employees as $employee) {
                $scheme = $employee->wageScheme;
                if (! $scheme || (int) $scheme->store_id !== (int) $period->store_id) {
                    throw new RuntimeException("Employee {$employee->employee_code} ({$employee->full_name}) does not have a valid store wage scheme assigned (BR-03).");
                }
                if (! $employee->workSchedule) {
                    throw new RuntimeException("Employee {$employee->employee_code} ({$employee->full_name}) does not have a work schedule assigned.");
                }
            }

            // Preserve any previously entered cash advance (vale) amounts on draft regeneration.
            $existingAdvances = PayrollRecord::withoutGlobalScope('store_tenant')
                ->where('payroll_period_id', $period->id)
                ->pluck('cash_advance', 'employee_id');

            $records = collect();

            foreach ($employees as $employee) {
                $logs = AttendanceLog::withoutGlobalScope('store_tenant')
                    ->where('store_id', $period->store_id)
                    ->where('employee_id', $employee->id)
                    ->whereBetween('log_date', [$period->period_start->toDateString(), $period->period_end->toDateString()])
                    ->whereNotNull('time_out')
                    ->where('is_exception', false)
                    ->get();

                $cashAdvance = (float) ($existingAdvances[$employee->id] ?? 0.00);
                $computed = $this->computeForEmployee($employee, $logs, $period->cutoff_type, $cashAdvance);

                $record = PayrollRecord::withoutGlobalScope('store_tenant')->updateOrCreate(
                    [
                        'payroll_period_id' => $period->id,
                        'employee_id' => $employee->id,
                    ],
                    array_merge($computed, ['store_id' => $period->store_id])
                );

                $records->push($record);
            }

            AuditLog::record(
                action: 'payroll.generated',
                targetTable: 'payroll_periods',
                targetId: $period->id,
                storeId: $period->store_id,
                details: "Generated payroll for {$records->count()} active employees ({$period->label()}).",
            );

            return $records;
        });
    }

    /**
     * Exact formula implementation from Specification Section 5.
     *
     * @param  Collection<int, AttendanceLog>  $logs
     * @return array<string, float|int>
     */
    public function computeForEmployee(
        Employee $employee,
        Collection $logs,
        string $cutoffType,
        float $cashAdvance = 0.00
    ): array {
        /** @var WageScheme $scheme */
        $scheme = $employee->wageScheme;
        $standardDailyHours = $employee->workSchedule->standardDailyHours();
        $baseRate = (float) $scheme->base_rate;
        $otMultiplier = (float) $scheme->ot_multiplier;
        $derivedHourlyRate = $scheme->derivedHourlyRate($standardDailyHours, self::MONTHLY_WORKING_DAYS);

        $totalRegularHrs = (float) $logs->sum(fn ($l) => (float) $l->regular_hrs);
        $totalLateMins = (int) $logs->sum(fn ($l) => (int) $l->late_mins);
        $totalUndertimeMins = (int) $logs->sum(fn ($l) => (int) $l->undertime_mins);
        $totalApprovedOtHrs = (float) $logs
            ->filter(fn ($l) => (bool) $l->ot_approved)
            ->sum(fn ($l) => (float) $l->ot_hrs);

        $periodFactor = $this->periodFactor($cutoffType);

        // Regular Pay Computation (Section 5.2)
        $regularPay = match ($scheme->pay_basis) {
            'hourly' => $totalRegularHrs * $baseRate,
            'daily' => $standardDailyHours > 0
                ? ($totalRegularHrs / $standardDailyHours) * $baseRate
                : 0.0,
            'monthly' => max(
                0.0,
                ($baseRate * $periodFactor) - ((($totalLateMins + $totalUndertimeMins) / 60) * $derivedHourlyRate)
            ),
            default => 0.0,
        };

        // Overtime Pay Computation (Section 5.2)
        $otPay = $totalApprovedOtHrs * $derivedHourlyRate * $otMultiplier;
        $grossPay = round($regularPay + $otPay, 2);

        // Statutory Deductions (Section 5.3)
        $monthlyBasis = $scheme->pay_basis === 'monthly'
            ? $baseRate
            : $scheme->monthlyEquivalent($standardDailyHours, self::MONTHLY_WORKING_DAYS);

        $sss = $scheme->hasStatutoryFlag('sss')
            ? round($this->computeMonthlySssEmployeeShare($monthlyBasis) * $periodFactor, 2)
            : 0.00;
        $philHealth = $scheme->hasStatutoryFlag('philhealth')
            ? round($this->computeMonthlyPhilHealthEmployeeShare($monthlyBasis) * $periodFactor, 2)
            : 0.00;
        $pagIbig = $scheme->hasStatutoryFlag('pagibig')
            ? round($this->computeMonthlyPagIbigEmployeeShare($monthlyBasis) * $periodFactor, 2)
            : 0.00;

        $cashAdvance = max(0.00, round($cashAdvance, 2));
        $totalDeductions = $sss + $philHealth + $pagIbig + $cashAdvance;
        $netPay = max(0.00, round($grossPay - $totalDeductions, 2));

        return [
            'regular_hrs' => round($totalRegularHrs, 2),
            'ot_hrs' => round($totalApprovedOtHrs, 2),
            'late_mins' => $totalLateMins,
            'undertime_mins' => $totalUndertimeMins,
            'regular_pay' => round($regularPay, 2),
            'ot_pay' => round($otPay, 2),
            'gross_pay' => $grossPay,
            'sss_ded' => $sss,
            'philhealth_ded' => $philHealth,
            'pagibig_ded' => $pagIbig,
            'cash_advance' => $cashAdvance,
            'net_pay' => $netPay,
        ];
    }

    /**
     * Update an employee's cash advance ('vale') on a draft payroll record and recompute net pay.
     */
    public function updateCashAdvance(PayrollRecord $record, float $cashAdvance): PayrollRecord
    {
        $period = $record->payrollPeriod()->withoutGlobalScope('store_tenant')->firstOrFail();
        if ($period->isLocked()) {
            throw new RuntimeException('Cannot update cash advance on a locked payroll period (BR-04).');
        }

        return DB::transaction(function () use ($record, $cashAdvance, $period) {
            $advance = max(0.00, round($cashAdvance, 2));
            $totalDeductions = (float) $record->sss_ded
                + (float) $record->philhealth_ded
                + (float) $record->pagibig_ded
                + $advance;

            $record->cash_advance = $advance;
            $record->net_pay = max(0.00, round((float) $record->gross_pay - $totalDeductions, 2));
            $record->save();

            AuditLog::record(
                action: 'payroll.cash_advance_updated',
                targetTable: 'payroll_records',
                targetId: $record->id,
                storeId: $period->store_id,
                details: sprintf('Updated cash advance (vale) to PHP %.2f for employee ID %d.', $advance, $record->employee_id),
            );

            return $record->fresh();
        });
    }

    /**
     * BR-04: Permanently lock a payroll period so records become immutable.
     */
    public function lockPeriod(PayrollPeriod $period): PayrollPeriod
    {
        if ($period->isLocked()) {
            return $period;
        }

        return DB::transaction(function () use ($period) {
            if ($period->payrollRecords()->withoutGlobalScope('store_tenant')->count() === 0) {
                throw new RuntimeException('Generate payroll records before locking this period.');
            }

            $period->status = 'locked';
            $period->save();

            AuditLog::record(
                action: 'payroll.period_locked',
                targetTable: 'payroll_periods',
                targetId: $period->id,
                storeId: $period->store_id,
                details: "Locked payroll period {$period->label()} — records are now immutable (BR-04).",
            );

            return $period->fresh();
        });
    }

    /**
     * Period proration factor relative to monthly compensation/statutory brackets.
     */
    private function periodFactor(string $cutoffType): float
    {
        return match ($cutoffType) {
            'weekly' => 0.25,
            'semi_monthly' => 0.50,
            'monthly' => 1.00,
            default => 0.50,
        };
    }

    /**
     * Philippine SSS 2025/2026 Employee Share (5% of Monthly Salary Credit, MSC ₱5,000–₱35,000).
     */
    private function computeMonthlySssEmployeeShare(float $monthlySalary): float
    {
        if ($monthlySalary <= 0) {
            return 0.00;
        }
        $msc = min(35000.0, max(5000.0, round($monthlySalary / 500) * 500));

        return round($msc * 0.05, 2);
    }

    /**
     * Philippine PhilHealth 2025/2026 Employee Share (2.5% of Monthly Basic Salary, floor ₱10k, cap ₱100k).
     */
    private function computeMonthlyPhilHealthEmployeeShare(float $monthlySalary): float
    {
        if ($monthlySalary <= 0) {
            return 0.00;
        }
        $basis = min(100000.0, max(10000.0, $monthlySalary));

        return round($basis * 0.025, 2);
    }

    /**
     * Philippine Pag-IBIG (HDMF) Employee Share (1% if <= ₱1,500, 2% otherwise, capped at ₱200/month).
     */
    private function computeMonthlyPagIbigEmployeeShare(float $monthlySalary): float
    {
        if ($monthlySalary <= 0) {
            return 0.00;
        }
        $rate = $monthlySalary <= 1500.0 ? 0.01 : 0.02;

        return round(min(200.0, $monthlySalary * $rate), 2);
    }
}
