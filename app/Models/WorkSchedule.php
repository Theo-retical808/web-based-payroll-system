<?php

namespace App\Models;

use App\Models\Concerns\BelongsToStore;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class WorkSchedule extends Model
{
    use BelongsToStore;

    protected $fillable = [
        'store_id',
        'shift_name',
        'time_in',
        'time_out',
        'break_mins',
    ];

    protected function casts(): array
    {
        return [
            'break_mins' => 'integer',
        ];
    }

    public function employees(): HasMany
    {
        return $this->hasMany(Employee::class, 'schedule_id');
    }

    public function standardDailyHours(): float
    {
        $in = Carbon::createFromFormat('H:i:s', strlen($this->time_in) === 5 ? $this->time_in.':00' : $this->time_in);
        $out = Carbon::createFromFormat('H:i:s', strlen($this->time_out) === 5 ? $this->time_out.':00' : $this->time_out);

        // Support overnight shifts (e.g., 22:00 to 06:00)
        if ($out->lessThanOrEqualTo($in)) {
            $out->addDay();
        }

        $totalMinutes = $in->diffInMinutes($out) - (int) $this->break_mins;

        return round(max(1.0, $totalMinutes / 60), 2);
    }
}
