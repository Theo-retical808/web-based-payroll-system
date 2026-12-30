<?php

namespace App\Models;

use App\Models\Concerns\BelongsToStore;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PayrollPeriod extends Model
{
    use BelongsToStore;

    protected $fillable = [
        'store_id',
        'period_start',
        'period_end',
        'cutoff_type',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'period_start' => 'date',
            'period_end' => 'date',
        ];
    }

    public function payrollRecords(): HasMany
    {
        return $this->hasMany(PayrollRecord::class);
    }

    public function isLocked(): bool
    {
        return $this->status === 'locked';
    }

    public function label(): string
    {
        return $this->period_start->format('M j, Y').' – '.$this->period_end->format('M j, Y');
    }

    public function cutoffLabel(): string
    {
        return match ($this->cutoff_type) {
            'weekly' => 'Weekly',
            'semi_monthly' => 'Semi-Monthly',
            'monthly' => 'Monthly',
            default => ucfirst($this->cutoff_type),
        };
    }
}
