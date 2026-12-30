<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\PayrollPeriod;
use App\Models\PayrollRecord;
use App\Services\PayrollEngineService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PayrollController extends Controller
{
    public function overview()
    {
        $periods = PayrollPeriod::withCount('payrollRecords')
            ->withSum('payrollRecords', 'gross_pay')
            ->withSum('payrollRecords', 'net_pay')
            ->withSum('payrollRecords', 'sss_ded')
            ->withSum('payrollRecords', 'philhealth_ded')
            ->withSum('payrollRecords', 'pagibig_ded')
            ->withSum('payrollRecords', 'cash_advance')
            ->latest('period_end')
            ->get();

        $latest = $periods->first();
        $totalDisbursed = (float) $periods->where('status', 'locked')->sum('payroll_records_sum_net_pay');
        $draftCount = $periods->where('status', 'draft')->count();
        $lockedCount = $periods->where('status', 'locked')->count();

        return view('payroll.overview', compact('periods', 'latest', 'totalDisbursed', 'draftCount', 'lockedCount'));
    }

    public function periods()
    {
        $periods = PayrollPeriod::withCount('payrollRecords')
            ->withSum('payrollRecords', 'gross_pay')
            ->withSum('payrollRecords', 'net_pay')
            ->latest('period_end')
            ->paginate(12);

        return view('payroll.periods', compact('periods'));
    }

    public function storePeriod(Request $request)
    {
        $storeId = auth()->user()->active_store_id;

        $validated = $request->validate([
            'period_start' => ['required', 'date'],
            'period_end' => ['required', 'date', 'after_or_equal:period_start'],
            'cutoff_type' => ['required', Rule::in(['weekly', 'semi_monthly', 'monthly'])],
        ]);

        $exists = PayrollPeriod::where('store_id', $storeId)
            ->whereDate('period_start', $validated['period_start'])
            ->whereDate('period_end', $validated['period_end'])
            ->where('cutoff_type', $validated['cutoff_type'])
            ->exists();

        if ($exists) {
            return back()->with('error', 'A payroll period with this exact date range and cutoff type already exists.');
        }

        $period = PayrollPeriod::create([
            'store_id' => $storeId,
            'period_start' => $validated['period_start'],
            'period_end' => $validated['period_end'],
            'cutoff_type' => $validated['cutoff_type'],
            'status' => 'draft',
        ]);

        AuditLog::record(
            action: 'payroll.period_created',
            targetTable: 'payroll_periods',
            targetId: $period->id,
            details: "Created {$period->cutoffLabel()} payroll period {$period->label()}.",
        );

        return redirect()->route('payroll.records', $period)
            ->with('success', 'Draft payroll period created. Click Generate Payroll to compute records.');
    }

    public function records(PayrollPeriod $period)
    {
        return view('payroll.records', compact('period'));
    }

    public function generate(PayrollPeriod $period, PayrollEngineService $engine)
    {
        try {
            $records = $engine->generate($period);

            return back()->with('success', "Payroll generated for {$records->count()} active employee(s).");
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function lock(PayrollPeriod $period, PayrollEngineService $engine)
    {
        try {
            $engine->lockPeriod($period);

            return back()->with('success', 'Payroll period locked. All records are now read-only and immutable.');
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function payslip(PayrollRecord $record)
    {
        $record->load([
            'store',
            'payrollPeriod',
            'employee.wageScheme',
            'employee.workSchedule',
        ]);

        return view('payroll.payslip', compact('record'));
    }

    public function downloadPdf(PayrollRecord $record)
    {
        $record->load([
            'store',
            'payrollPeriod',
            'employee.wageScheme',
            'employee.workSchedule',
        ]);

        AuditLog::record(
            action: 'payroll.payslip_pdf_downloaded',
            targetTable: 'payroll_records',
            targetId: $record->id,
            details: "Downloaded PDF payslip for {$record->employee->employee_code} ({$record->payrollPeriod->label()}).",
        );

        $pdf = Pdf::loadView('payroll.payslip-pdf', compact('record'))
            ->setPaper('a4', 'portrait');

        $filename = sprintf(
            'payslip-%s-%s.pdf',
            $record->employee->employee_code,
            $record->payrollPeriod->period_end->format('Y-m-d')
        );

        return $pdf->download($filename);
    }
}
