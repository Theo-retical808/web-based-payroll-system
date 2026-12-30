<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Models\AttendanceLog;
use App\Models\AuditLog;
use App\Models\Employee;
use App\Models\PayrollRecord;
use App\Services\QrCodeService;
use Barryvdh\DomPDF\Facade\Pdf;

class EmployeePortalController extends Controller
{
    private function currentEmployee(): Employee
    {
        $employee = Employee::with(['store', 'wageScheme', 'workSchedule'])
            ->where('user_id', auth()->id())
            ->first();

        abort_unless($employee, 403, 'No employee 201 profile is linked to this login account.');

        return $employee;
    }

    public function dashboard(QrCodeService $qrCode)
    {
        $employee = $this->currentEmployee();
        $rawToken = $employee->raw_qr_token ?: $employee->rotateQrToken();
        $qrSvg = $qrCode->svg($rawToken, 200);

        $recentLogs = AttendanceLog::where('employee_id', $employee->id)
            ->latest('log_date')
            ->latest('time_in')
            ->take(10)
            ->get();

        $payslips = PayrollRecord::with('payrollPeriod')
            ->where('employee_id', $employee->id)
            ->whereHas('payrollPeriod', fn ($q) => $q->where('status', 'locked'))
            ->latest()
            ->take(6)
            ->get();

        return view('portal.dashboard', compact('employee', 'qrSvg', 'recentLogs', 'payslips'));
    }

    public function attendance()
    {
        $employee = $this->currentEmployee();
        $logs = AttendanceLog::where('employee_id', $employee->id)
            ->latest('log_date')
            ->latest('time_in')
            ->paginate(20);

        return view('portal.attendance', compact('employee', 'logs'));
    }

    public function payslips()
    {
        $employee = $this->currentEmployee();
        $records = PayrollRecord::with('payrollPeriod')
            ->where('employee_id', $employee->id)
            ->whereHas('payrollPeriod', fn ($q) => $q->where('status', 'locked'))
            ->latest()
            ->paginate(12);

        return view('portal.payslips', compact('employee', 'records'));
    }

    public function showPayslip(PayrollRecord $record)
    {
        $employee = $this->currentEmployee();
        abort_unless($record->employee_id === $employee->id, 403, 'You can only view your own payslips.');

        $record->load(['store', 'payrollPeriod', 'employee.wageScheme', 'employee.workSchedule']);
        abort_unless($record->payrollPeriod->isLocked(), 403, 'This payslip has not yet been finalized.');

        return view('payroll.payslip', ['record' => $record, 'portalMode' => true]);
    }

    public function downloadPdf(PayrollRecord $record)
    {
        $employee = $this->currentEmployee();
        abort_unless($record->employee_id === $employee->id, 403, 'You can only download your own payslips.');

        $record->load(['store', 'payrollPeriod', 'employee.wageScheme', 'employee.workSchedule']);
        abort_unless($record->payrollPeriod->isLocked(), 403, 'This payslip has not yet been finalized.');

        AuditLog::record(
            action: 'portal.payslip_downloaded',
            targetTable: 'payroll_records',
            targetId: $record->id,
            storeId: $employee->store_id,
            details: "Employee {$employee->employee_code} downloaded personal PDF payslip.",
        );

        $pdf = Pdf::loadView('payroll.payslip-pdf', compact('record'))->setPaper('a4', 'portrait');

        return $pdf->download("payslip-{$employee->employee_code}-{$record->payrollPeriod->period_end->format('Y-m-d')}.pdf");
    }
}
