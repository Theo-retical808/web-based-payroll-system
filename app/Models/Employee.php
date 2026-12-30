<?php

namespace App\Models;

use App\Models\Concerns\BelongsToStore;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Employee extends Model
{
    use BelongsToStore;

    protected $fillable = [
        'store_id',
        'user_id',
        'wage_scheme_id',
        'schedule_id',
        'employee_code',
        'full_name',
        'position',
        'qr_token_hash',
        'qr_token_encrypted',
        'sss_no',
        'philhealth_no',
        'pagibig_no',
        'status',
    ];

    protected $hidden = [
        'qr_token_encrypted',
    ];

    protected function casts(): array
    {
        return [
            'qr_token_encrypted' => 'encrypted',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function wageScheme(): BelongsTo
    {
        return $this->belongsTo(WageScheme::class);
    }

    public function workSchedule(): BelongsTo
    {
        return $this->belongsTo(WorkSchedule::class, 'schedule_id');
    }

    public function attendanceLogs(): HasMany
    {
        return $this->hasMany(AttendanceLog::class);
    }

    public function payrollRecords(): HasMany
    {
        return $this->hasMany(PayrollRecord::class);
    }

    public static function hashQrToken(string $rawToken): string
    {
        return hash('sha256', trim($rawToken));
    }

    public static function generateQrTokenPair(string $employeeCode): array
    {
        $raw = 'PGS-'.$employeeCode.'-'.Str::upper(Str::random(24));

        return [
            'raw' => $raw,
            'hash' => self::hashQrToken($raw),
        ];
    }

    public function rotateQrToken(): string
    {
        $pair = self::generateQrTokenPair($this->employee_code);
        $this->qr_token_hash = $pair['hash'];
        $this->qr_token_encrypted = $pair['raw'];
        $this->save();

        return $pair['raw'];
    }

    public function getRawQrTokenAttribute(): ?string
    {
        try {
            return $this->qr_token_encrypted;
        } catch (\Throwable) {
            return null;
        }
    }
}
