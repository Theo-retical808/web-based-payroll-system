<?php

namespace App\Models;

use App\Models\Concerns\BelongsToStore;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class WageScheme extends Model
{
    use BelongsToStore;

    protected $fillable = [
        'store_id',
        'scheme_name',
        'pay_basis',
        'base_rate',
        'ot_multiplier',
        'grace_mins',
        'statutory_flags',
    ];

    protected function casts(): array
    {
        return [
            'base_rate' => 'decimal:2',
            'ot_multiplier' => 'decimal:2',
            'grace_mins' => 'integer',
            'statutory_flags' => 'array',
        ];
    }

    public function employees(): HasMany
    {
        return $this->hasMany(Employee::class);
    }

    public function hasStatutoryFlag(string $key): bool
    {
        return (bool) data_get($this->statutory_flags, $key, false);
    }

    public function derivedHourlyRate(float $standardDailyHours = 8.0, float $monthlyWorkingDays = 22.0): float
    {
        $base = (float) $this->base_rate;

        return match ($this->pay_basis) {
            'hourly' => $base,
            'daily' => $standardDailyHours > 0 ? $base / $standardDailyHours : 0.0,
            'monthly' => ($monthlyWorkingDays > 0 && $standardDailyHours > 0)
                ? $base / ($monthlyWorkingDays * $standardDailyHours)
                : 0.0,
            default => 0.0,
        };
    }

    public function monthlyEquivalent(float $standardDailyHours = 8.0, float $monthlyWorkingDays = 22.0): float
    {
        $base = (float) $this->base_rate;

        return match ($this->pay_basis) {
            'monthly' => $base,
            'daily' => $base * $monthlyWorkingDays,
            'hourly' => $base * $standardDailyHours * $monthlyWorkingDays,
            default => 0.0,
        };
    }
}
