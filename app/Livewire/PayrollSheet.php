<?php

namespace App\Livewire;

use App\Models\PayrollPeriod;
use App\Models\PayrollRecord;
use App\Services\PayrollEngineService;
use Livewire\Component;

class PayrollSheet extends Component
{
    public PayrollPeriod $period;
    /** @var array<int, string> */
    public array $cashAdvances = [];
    public ?string $feedback = null;
    public string $feedbackType = 'success';

    public function mount(PayrollPeriod $period): void
    {
        $this->period = $period;
        $this->loadAdvances();
    }

    private function loadAdvances(): void
    {
        $this->cashAdvances = [];
        $records = PayrollRecord::where('payroll_period_id', $this->period->id)->get(['id', 'cash_advance']);
        foreach ($records as $record) {
            $this->cashAdvances[$record->id] = number_format((float) $record->cash_advance, 2, '.', '');
        }
    }

    public function generatePayroll(PayrollEngineService $engine): void
    {
        try {
            $records = $engine->generate($this->period->fresh());
            $this->period = $this->period->fresh();
            $this->loadAdvances();
            $this->feedback = "Payroll computed for {$records->count()} active employee(s).";
            $this->feedbackType = 'success';
        } catch (\Throwable $e) {
            $this->feedback = $e->getMessage();
            $this->feedbackType = 'error';
        }
    }

    public function saveAdvance(int $recordId, PayrollEngineService $engine): void
    {
        try {
            $record = PayrollRecord::where('payroll_period_id', $this->period->id)->findOrFail($recordId);
            $amount = max(0.0, (float) ($this->cashAdvances[$recordId] ?? 0));
            $updated = $engine->updateCashAdvance($record, $amount);
            $this->cashAdvances[$recordId] = number_format((float) $updated->cash_advance, 2, '.', '');
            $this->feedback = 'Cash advance (vale) updated and net pay recalculated.';
            $this->feedbackType = 'success';
        } catch (\Throwable $e) {
            $this->feedback = $e->getMessage();
            $this->feedbackType = 'error';
        }
    }

    public function lockPeriod(PayrollEngineService $engine): void
    {
        try {
            $this->period = $engine->lockPeriod($this->period->fresh());
            $this->feedback = 'Payroll period locked. All records are now immutable (BR-04).';
            $this->feedbackType = 'success';
        } catch (\Throwable $e) {
            $this->feedback = $e->getMessage();
            $this->feedbackType = 'error';
        }
    }

    public function render()
    {
        $records = PayrollRecord::with(['employee:id,employee_code,full_name,position,wage_scheme_id', 'employee.wageScheme:id,scheme_name,pay_basis,base_rate'])
            ->where('payroll_period_id', $this->period->id)
            ->get()
            ->sortBy(fn ($r) => $r->employee->employee_code)
            ->values();

        return view('livewire.payroll-sheet', [
            'records' => $records,
            'totals' => [
                'gross' => (float) $records->sum('gross_pay'),
                'sss' => (float) $records->sum('sss_ded'),
                'philhealth' => (float) $records->sum('philhealth_ded'),
                'pagibig' => (float) $records->sum('pagibig_ded'),
                'advance' => (float) $records->sum('cash_advance'),
                'net' => (float) $records->sum('net_pay'),
            ],
        ]);
    }
}
