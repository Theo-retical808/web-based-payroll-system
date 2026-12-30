<?php

namespace App\Models;

use App\Models\Concerns\BelongsToStore;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

class PayrollRecord extends Model
{
    use BelongsToStore;

    protected $fillable = [
        'store_id',
        'payroll_period_id',
        'employee_id',
        'regular_hrs',
        'ot_hrs',
        'late_mins',
        'undertime_mins',
        'regular_pay',
        'ot_pay',
        'gross_pay',
        'sss_ded',
        'philhealth_ded',
        'pagibig_ded',
        'cash_advance',
        'net_pay',
    ];

    protected function casts(): array
    {
        return [
            'regular_hrs' => 'decimal:2',
            'ot_hrs' => 'decimal:2',
            'late_mins' => 'integer',
            'undertime_mins' => 'integer',
            'regular_pay' => 'decimal:2',
            'ot_pay' => 'decimal:2',
            'gross_pay' => 'decimal:2',
            'sss_ded' => 'decimal:2',
            'philhealth_ded' => 'decimal:2',
            'pagibig_ded' => 'decimal:2',
            'cash_advance' => 'decimal:2',
            'net_pay' => 'decimal:2',
        ];
    }

    protected static function booted(): void
    {
        // BR-04: Locked payroll period records are strictly read-only and immutable.
        static::updating(function (self $record) {
            if ($record->payrollPeriod()->withoutGlobalScope('store_tenant')->where('status', 'locked')->exists()) {
                throw new LogicException('Cannot modify payroll records for a locked payroll period (BR-04).');
            }
        });

        static::deleting(function (self $record) {
            if ($record->payrollPeriod()->withoutGlobalScope('store_tenant')->where('status', 'locked')->exists()) {
                throw new LogicException('Cannot delete payroll records for a locked payroll period (BR-04).');
            }
        });
    }

    public function payrollPeriod(): BelongsTo
    {
        return $this->belongsTo(PayrollPeriod::class);
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function totalDeductions(): float
    {
        return round(
            (float) $this->sss_ded
            + (float) $this->philhealth_ded
            + (float) $this->pagibig_ded
            + (float) $this->cash_advance,
            2
        );
    }
}
