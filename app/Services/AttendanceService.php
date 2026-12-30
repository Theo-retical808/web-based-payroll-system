<?php

namespace App\Services;

use App\Models\AttendanceLog;
use App\Models\AuditLog;
use App\Models\Employee;
use App\Models\Store;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class AttendanceService
{
    public const COOLDOWN_SECONDS = 10;

    public function __construct(
        private readonly DtrCalculatorService $dtrCalculator
    ) {}

    /**
     * Record a QR scan or manual fallback check-in/out event inside a DB transaction.
     *
     * @return array{log: AttendanceLog, action: string, employee: Employee, message: string}
     */
    public function recordByQrToken(string $rawToken, int $storeId, ?int $actorUserId = null): array
    {
        $hash = Employee::hashQrToken($rawToken);

        $employee = Employee::withoutGlobalScope('store_tenant')
            ->with(['wageScheme' => fn ($q) => $q->withoutGlobalScope('store_tenant'), 'workSchedule' => fn ($q) => $q->withoutGlobalScope('store_tenant')])
            ->where('store_id', $storeId)
            ->where('qr_token_hash', $hash)
            ->where('status', 'active')
            ->first();

        if (! $employee) {
            AuditLog::record(
                action: 'attendance.qr_rejected',
                targetTable: 'attendance_logs',
                targetId: null,
                storeId: $storeId,
                details: 'Unrecognized or inactive QR token scanned at kiosk.',
                userId: $actorUserId,
            );

            throw new RuntimeException('QR code not recognized or employee is inactive for this store.');
        }

        return $this->processScan($employee, 'qr', null, $actorUserId);
    }

    /**
     * FR-07: Manual Employee ID fallback modal entry.
     *
     * @return array{log: AttendanceLog, action: string, employee: Employee, message: string}
     */
    public function recordByEmployeeCode(string $employeeCode, int $storeId, ?string $reason = null, ?int $actorUserId = null): array
    {
        $employee = Employee::withoutGlobalScope('store_tenant')
            ->with(['wageScheme' => fn ($q) => $q->withoutGlobalScope('store_tenant'), 'workSchedule' => fn ($q) => $q->withoutGlobalScope('store_tenant')])
            ->where('store_id', $storeId)
            ->where('employee_code', strtoupper(trim($employeeCode)))
            ->where('status', 'active')
            ->first();

        if (! $employee) {
            throw new RuntimeException('Employee ID not found or inactive in this store.');
        }

        return $this->processScan($employee, 'manual_fallback', $reason, $actorUserId);
    }

    /**
     * Core scan processor enforcing BR-01 (10-second cooldown), BR-02 (session validation),
     * NFR-04 (DB transaction), and FR-07 (audit logging for manual fallback).
     *
     * @return array{log: AttendanceLog, action: string, employee: Employee, message: string}
     */
    public function processScan(
        Employee $employee,
        string $method,
        ?string $remarks = null,
        ?int $actorUserId = null,
        ?Carbon $timestamp = null
    ): array {
        $now = $timestamp ?? now();
        $store = Store::find($employee->store_id);

        if (! $store || ! $store->isActive()) {
            throw new RuntimeException('This store account is currently suspended.');
        }

        $cooldownKey = "attendance_cooldown:{$employee->id}";

        return DB::transaction(function () use ($employee, $method, $remarks, $actorUserId, $now, $cooldownKey) {
            // BR-01: 10-second cooldown enforced via cache AND database timestamp check.
            $lastCacheScan = Cache::get($cooldownKey);
            if ($lastCacheScan && abs($now->diffInSeconds(Carbon::parse($lastCacheScan), false)) < self::COOLDOWN_SECONDS) {
                $remaining = self::COOLDOWN_SECONDS - abs((int) $now->diffInSeconds(Carbon::parse($lastCacheScan)));
                throw new RuntimeException("Duplicate scan blocked (10s cooldown). Please wait {$remaining}s before scanning again.");
            }

            $recentDbLog = AttendanceLog::withoutGlobalScope('store_tenant')
                ->where('employee_id', $employee->id)
                ->latest('updated_at')
                ->first();

            if ($recentDbLog) {
                $lastEvent = $recentDbLog->time_out ?? $recentDbLog->time_in;
                if ($lastEvent && abs($now->getTimestamp() - $lastEvent->getTimestamp()) < self::COOLDOWN_SECONDS) {
                    $remaining = max(1, self::COOLDOWN_SECONDS - abs($now->getTimestamp() - $lastEvent->getTimestamp()));
                    throw new RuntimeException("Duplicate scan blocked (10s cooldown). Please wait {$remaining}s before scanning again.");
                }
            }

            $schedule = $employee->workSchedule()->withoutGlobalScope('store_tenant')->firstOrFail();
            $wageScheme = $employee->wageScheme()->withoutGlobalScope('store_tenant')->firstOrFail();

            $today = $now->toDateString();

            // Flag any older unclosed sessions (prior to today) as DTR exceptions (BR-02).
            AttendanceLog::withoutGlobalScope('store_tenant')
                ->where('employee_id', $employee->id)
                ->whereNull('time_out')
                ->where('log_date', '<', $today)
                ->where('is_exception', false)
                ->update([
                    'is_exception' => true,
                    'remarks' => DB::raw("COALESCE(remarks, 'Unclosed Time In session — manual review required (BR-02)')"),
                ]);

            // Look for an open Time In session on today's date (BR-02).
            $openLog = AttendanceLog::withoutGlobalScope('store_tenant')
                ->where('employee_id', $employee->id)
                ->whereDate('log_date', $today)
                ->whereNull('time_out')
                ->lockForUpdate()
                ->latest('time_in')
                ->first();

            if ($openLog) {
                $metrics = $this->dtrCalculator->calculate(
                    actualIn: $openLog->time_in,
                    actualOut: $now,
                    schedule: $schedule,
                    wageScheme: $wageScheme,
                    logDate: $openLog->log_date,
                );

                $openLog->time_out = $now;
                $openLog->regular_hrs = $metrics['regular_hrs'];
                $openLog->late_mins = $metrics['late_mins'];
                $openLog->undertime_mins = $metrics['undertime_mins'];
                $openLog->ot_hrs = $metrics['ot_hrs'];
                if ($method === 'manual_fallback') {
                    $openLog->method = 'manual_fallback';
                }
                if ($remarks) {
                    $openLog->remarks = trim(($openLog->remarks ? $openLog->remarks.' | ' : '').$remarks);
                }
                $openLog->save();

                Cache::put($cooldownKey, $now->toIso8601String(), self::COOLDOWN_SECONDS);

                if ($method === 'manual_fallback') {
                    AuditLog::record(
                        action: 'attendance.manual_fallback_out',
                        targetTable: 'attendance_logs',
                        targetId: $openLog->id,
                        storeId: $employee->store_id,
                        details: "Manual Time Out for {$employee->employee_code} ({$employee->full_name}). ".($remarks ?: 'No note provided.'),
                        userId: $actorUserId,
                    );
                }

                return [
                    'log' => $openLog->fresh(),
                    'action' => 'TIME OUT',
                    'employee' => $employee,
                    'message' => "TIME OUT recorded for {$employee->full_name} at {$now->format('h:i A')}.",
                ];
            }

            // Otherwise record a fresh TIME IN session.
            $metrics = $this->dtrCalculator->calculate(
                actualIn: $now,
                actualOut: null,
                schedule: $schedule,
                wageScheme: $wageScheme,
                logDate: $now,
            );

            $log = AttendanceLog::withoutGlobalScope('store_tenant')->create([
                'store_id' => $employee->store_id,
                'employee_id' => $employee->id,
                'log_date' => $today,
                'time_in' => $now,
                'time_out' => null,
                'method' => $method,
                'regular_hrs' => 0,
                'late_mins' => $metrics['late_mins'],
                'undertime_mins' => 0,
                'ot_hrs' => 0,
                'ot_approved' => false,
                'is_exception' => false,
                'remarks' => $remarks,
            ]);

            Cache::put($cooldownKey, $now->toIso8601String(), self::COOLDOWN_SECONDS);

            if ($method === 'manual_fallback') {
                AuditLog::record(
                    action: 'attendance.manual_fallback_in',
                    targetTable: 'attendance_logs',
                    targetId: $log->id,
                    storeId: $employee->store_id,
                    details: "Manual Time In for {$employee->employee_code} ({$employee->full_name}). ".($remarks ?: 'No note provided.'),
                    userId: $actorUserId,
                );
            }

            return [
                'log' => $log,
                'action' => 'TIME IN',
                'employee' => $employee,
                'message' => "TIME IN recorded for {$employee->full_name} at {$now->format('h:i A')}."
                    .($metrics['late_mins'] > 0 ? " ({$metrics['late_mins']}m late)" : ''),
            ];
        });
    }

    /**
     * Resolve an unclosed or disputed DTR exception by setting exact times & recalculating metrics.
     */
    public function resolveException(AttendanceLog $log, Carbon $timeIn, Carbon $timeOut, bool $approveOt, ?string $remarks = null): AttendanceLog
    {
        if ($timeOut->lessThanOrEqualTo($timeIn)) {
            throw new RuntimeException('Time Out must be later than Time In.');
        }

        return DB::transaction(function () use ($log, $timeIn, $timeOut, $approveOt, $remarks) {
            $employee = $log->employee()->withoutGlobalScope('store_tenant')->firstOrFail();
            $schedule = $employee->workSchedule()->withoutGlobalScope('store_tenant')->firstOrFail();
            $wageScheme = $employee->wageScheme()->withoutGlobalScope('store_tenant')->firstOrFail();

            $metrics = $this->dtrCalculator->calculate(
                actualIn: $timeIn,
                actualOut: $timeOut,
                schedule: $schedule,
                wageScheme: $wageScheme,
                logDate: $log->log_date,
            );

            $log->update([
                'time_in' => $timeIn,
                'time_out' => $timeOut,
                'regular_hrs' => $metrics['regular_hrs'],
                'late_mins' => $metrics['late_mins'],
                'undertime_mins' => $metrics['undertime_mins'],
                'ot_hrs' => $metrics['ot_hrs'],
                'ot_approved' => $approveOt,
                'is_exception' => false,
                'method' => 'manual_fallback',
                'remarks' => $remarks ?: 'Resolved by store manager.',
            ]);

            AuditLog::record(
                action: 'attendance.exception_resolved',
                targetTable: 'attendance_logs',
                targetId: $log->id,
                storeId: $log->store_id,
                details: "Resolved DTR exception for {$employee->employee_code} ({$log->log_date->toDateString()}).",
            );

            return $log->fresh();
        });
    }

    /**
     * Flag all past unclosed sessions in a store as DTR exceptions (BR-02).
     */
    public function flagUnclosedSessions(int $storeId): int
    {
        return AttendanceLog::withoutGlobalScope('store_tenant')
            ->where('store_id', $storeId)
            ->whereNull('time_out')
            ->where('log_date', '<', now()->toDateString())
            ->where('is_exception', false)
            ->update([
                'is_exception' => true,
                'remarks' => DB::raw("COALESCE(remarks, 'Unclosed Time In session — manual review required (BR-02)')"),
            ]);
    }
}
