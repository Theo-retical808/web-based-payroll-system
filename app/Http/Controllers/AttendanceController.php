<?php

namespace App\Http\Controllers;

use App\Models\AttendanceLog;
use App\Models\AuditLog;
use App\Models\Employee;
use App\Services\AttendanceService;
use Carbon\Carbon;
use Illuminate\Http\Request;

class AttendanceController extends Controller
{
    public function overview()
    {
        $store = auth()->user()->activeStore();
        $today = Carbon::today();
        $monthStart = $today->copy()->startOfMonth();

        $todayLogs = AttendanceLog::with('employee:id,employee_code,full_name,position')
            ->whereDate('log_date', $today->toDateString())
            ->orderBy('time_in')
            ->get();

        $monthLogs = AttendanceLog::whereDate('log_date', '>=', $monthStart->toDateString())->get();

        $summary = [
            'active_employees' => Employee::where('status', 'active')->count(),
            'present_today' => $todayLogs->count(),
            'open_sessions_today' => $todayLogs->whereNull('time_out')->count(),
            'late_this_month' => $monthLogs->where('late_mins', '>', 0)->count(),
            'manual_this_month' => $monthLogs->where('method', 'manual_fallback')->count(),
            'exceptions_open' => AttendanceLog::where('is_exception', true)->count(),
            'ot_pending' => AttendanceLog::where('ot_hrs', '>', 0)->where('ot_approved', false)->count(),
        ];

        $chartLabels = [];
        $chartPresent = [];
        $chartLate = [];
        for ($i = 13; $i >= 0; $i--) {
            $d = Carbon::today()->subDays($i);
            $logs = AttendanceLog::whereDate('log_date', $d->toDateString())->get();
            $chartLabels[] = $d->format('M j');
            $chartPresent[] = $logs->count();
            $chartLate[] = $logs->where('late_mins', '>', 0)->count();
        }

        return view('attendance.overview', compact('store', 'todayLogs', 'summary', 'chartLabels', 'chartPresent', 'chartLate'));
    }

    public function records(Request $request)
    {
        $query = AttendanceLog::with(['employee:id,employee_code,full_name,position,schedule_id', 'employee.workSchedule:id,shift_name']);

        if ($search = $request->string('search')->trim()->toString()) {
            $query->whereHas('employee', function ($q) use ($search) {
                $q->where('full_name', 'like', "%{$search}%")
                    ->orWhere('employee_code', 'like', "%{$search}%");
            });
        }

        if ($method = $request->string('method')->trim()->toString()) {
            if (in_array($method, ['qr', 'manual_fallback'], true)) {
                $query->where('method', $method);
            }
        }

        if ($from = $request->string('from')->trim()->toString()) {
            $query->whereDate('log_date', '>=', $from);
        }

        if ($to = $request->string('to')->trim()->toString()) {
            $query->whereDate('log_date', '<=', $to);
        }

        if ($request->string('filter')->toString() === 'exceptions') {
            $query->where('is_exception', true);
        } elseif ($request->string('filter')->toString() === 'late') {
            $query->where('late_mins', '>', 0);
        }

        $logs = $query->latest('log_date')->latest('time_in')->paginate(20)->withQueryString();

        return view('attendance.records', compact('logs'));
    }

    public function terminal()
    {
        $store = auth()->user()->activeStore();

        return redirect()->route('kiosk.show', $store->store_code);
    }

    public function adjustments()
    {
        $exceptions = AttendanceLog::with(['employee:id,employee_code,full_name,position,schedule_id', 'employee.workSchedule:id,shift_name,time_in,time_out,break_mins'])
            ->where(function ($q) {
                $q->where('is_exception', true)->orWhereNull('time_out');
            })
            ->latest('log_date')
            ->get();

        $pendingOt = AttendanceLog::with('employee:id,employee_code,full_name,position')
            ->where('ot_hrs', '>', 0)
            ->where('ot_approved', false)
            ->where('is_exception', false)
            ->latest('log_date')
            ->get();

        return view('attendance.adjustments', compact('exceptions', 'pendingOt'));
    }

    public function scanExceptions(AttendanceService $service)
    {
        $count = $service->flagUnclosedSessions(auth()->user()->active_store_id);

        return back()->with('success', "Scanned unclosed past sessions. {$count} new exception(s) flagged.");
    }

    public function resolveException(Request $request, AttendanceLog $log, AttendanceService $service)
    {
        $validated = $request->validate([
            'time_in' => ['required', 'date'],
            'time_out' => ['required', 'date', 'after:time_in'],
            'ot_approved' => ['nullable', 'boolean'],
            'remarks' => ['nullable', 'string', 'max:255'],
        ]);

        $service->resolveException(
            log: $log,
            timeIn: Carbon::parse($validated['time_in']),
            timeOut: Carbon::parse($validated['time_out']),
            approveOt: $request->boolean('ot_approved'),
            remarks: $validated['remarks'] ?? null,
        );

        return back()->with('success', 'DTR exception resolved and hours recalculated.');
    }

    public function approveOt(AttendanceLog $log)
    {
        $log->update(['ot_approved' => true]);

        AuditLog::record(
            action: 'attendance.ot_approved',
            targetTable: 'attendance_logs',
            targetId: $log->id,
            details: "Approved {$log->ot_hrs}h overtime for log #{$log->id} ({$log->log_date->toDateString()}).",
        );

        return back()->with('success', "Approved {$log->ot_hrs} OT hours.");
    }

    public function rejectOt(AttendanceLog $log)
    {
        $log->update(['ot_approved' => false, 'remarks' => trim(($log->remarks ? $log->remarks.' | ' : '').'OT not approved.')]);

        AuditLog::record(
            action: 'attendance.ot_rejected',
            targetTable: 'attendance_logs',
            targetId: $log->id,
            details: "Rejected overtime for log #{$log->id} ({$log->log_date->toDateString()}).",
        );

        return back()->with('success', 'Overtime marked as not approved.');
    }
}
