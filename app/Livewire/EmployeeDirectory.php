<?php

namespace App\Livewire;

use App\Models\Employee;
use App\Models\WageScheme;
use Livewire\Component;
use Livewire\WithPagination;

class EmployeeDirectory extends Component
{
    use WithPagination;

    public string $search = '';
    public string $status = 'active';
    public string $wageSchemeId = '';

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingStatus(): void
    {
        $this->resetPage();
    }

    public function updatingWageSchemeId(): void
    {
        $this->resetPage();
    }

    public function render()
    {
        $query = Employee::with(['wageScheme:id,scheme_name,pay_basis,base_rate', 'workSchedule:id,shift_name,time_in,time_out', 'user:id,email']);

        if (trim($this->search) !== '') {
            $term = trim($this->search);
            $query->where(function ($q) use ($term) {
                $q->where('full_name', 'like', "%{$term}%")
                    ->orWhere('employee_code', 'like', "%{$term}%")
                    ->orWhere('position', 'like', "%{$term}%");
            });
        }

        if (in_array($this->status, ['active', 'archived'], true)) {
            $query->where('status', $this->status);
        }

        if ($this->wageSchemeId !== '') {
            $query->where('wage_scheme_id', (int) $this->wageSchemeId);
        }

        return view('livewire.employee-directory', [
            'employees' => $query->orderBy('employee_code')->paginate(12),
            'wageSchemes' => WageScheme::orderBy('scheme_name')->get(['id', 'scheme_name']),
        ]);
    }
}
