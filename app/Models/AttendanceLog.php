<?php

namespace App\Models;

use App\Models\Concerns\BelongsToStore;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AttendanceLog extends Model
{
    use BelongsToStore;

    protected $fillable = [
        'store_id',
        'employee_id',
        'log_date',
        'time_in',
        'time_out',
        'method',
        'regular_hrs',
        'late_mins',
        'undertime_mins',
        'ot_hrs',
        'ot_approved',
        'is_exception',
        'remarks',
    ];

    protected function casts(): array
    {
        return [
            'log_date' => 'date',
            'time_in' => 'datetime',
            'time_out' => 'datetime',
            'regular_hrs' => 'decimal:2',
            'late_mins' => 'integer',
            'undertime_mins' => 'integer',
            'ot_hrs' => 'decimal:2',
            'ot_approved' => 'boolean',
            'is_exception' => 'boolean',
        ];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function isOpen(): bool
    {
        return $this->time_out === null;
    }

    public function statusLabel(): string
    {
        if ($this->is_exception) {
            return 'Exception';
        }
        if ($this->isOpen()) {
            return 'Open Session';
        }
        if ($this->late_mins > 0) {
            return 'Late';
        }

        return 'Present';
    }
}
