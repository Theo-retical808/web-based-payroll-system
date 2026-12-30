<?php

namespace App\Http\Controllers;

use App\Models\AttendanceLog;
use App\Models\AuditLog;
use App\Models\Employee;
use App\Models\PayrollPeriod;
use App\Models\WageScheme;
use App\Models\WorkSchedule;
use Carbon\Carbon;

class DashboardController extends Controller
{
    public function index()
    {
        $store = auth()->user()->activeStore();
        $today = Carbon::today()->toDateString();

        $activeEmployees = Employee::where('status', 'active')->count();
        $archivedEmployees = Employee::where('status', 'archived')->count();
        $todayLogs = AttendanceLog::whereDate('log_date', $today)->get();
        $presentToday = $todayLogs->count();
        $lateToday = $todayLogs->where('late_mins', '>', 0)->count();
        $exceptionCount = AttendanceLog::where('is_exception', true)->count();
        $wageSchemeCount = WageScheme::count();
        $scheduleCount = WorkSchedule::count();

        // 14-day trend for Chart.js
        $chartLabels = [];
        $chartOnTime = [];
        $chartLate = [];
        $chartManual = [];
        for ($i = 13; $i >= 0; $i--) {
            $date = Carbon::today()->subDays($i);
            $dayLogs = AttendanceLog::whereDate('log_date', $date->toDateString())->get();
            $chartLabels[] = $date->format('M j');
            $chartOnTime[] = $dayLogs->where('late_mins', 0)->count();
            $chartLate[] = $dayLogs->where('late_mins', '>', 0)->count();
            $chartManual[] = $dayLogs->where('method', 'manual_fallback')->count();
        }

        $periods = PayrollPeriod::withCount('payrollRecords')
            ->withSum('payrollRecords', 'net_pay')
            ->latest('period_end')
            ->take(5)
            ->get();

        $recentLogs = AttendanceLog::with('employee:id,employee_code,full_name,position')
            ->latest('log_date')
            ->latest('time_in')
            ->take(8)
            ->get();

        $recentAudits = AuditLog::with('user:id,name')
            ->where('store_id', $store?->id)
            ->latest('created_at')
            ->take(6)
            ->get();

        return view('dashboard.index', compact(
            'store',
            'activeEmployees',
            'archivedEmployees',
            'presentToday',
            'lateToday',
            'exceptionCount',
            'wageSchemeCount',
            'scheduleCount',
            'chartLabels',
            'chartOnTime',
            'chartLate',
            'chartManual',
            'periods',
            'recentLogs',
            'recentAudits',
        ));
    }
}
