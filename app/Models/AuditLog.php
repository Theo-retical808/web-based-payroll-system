<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

class AuditLog extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'store_id',
        'user_id',
        'action',
        'target_table',
        'target_id',
        'ip_address',
        'details',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::updating(function () {
            throw new LogicException('Audit logs are immutable and cannot be modified.');
        });

        static::deleting(function () {
            throw new LogicException('Audit logs are immutable and cannot be deleted.');
        });
    }

    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public static function record(
        string $action,
        string $targetTable,
        ?int $targetId = null,
        ?int $storeId = null,
        ?string $details = null,
        ?int $userId = null,
    ): self {
        $resolvedUserId = $userId ?? auth()->id();
        $resolvedStoreId = $storeId ?? (auth()->check() ? auth()->user()->active_store_id : null);

        return self::create([
            'store_id' => $resolvedStoreId,
            'user_id' => $resolvedUserId,
            'action' => $action,
            'target_table' => $targetTable,
            'target_id' => $targetId,
            'ip_address' => app()->runningInConsole() ? '127.0.0.1' : request()->ip(),
            'details' => $details,
            'created_at' => now(),
        ]);
    }
}
