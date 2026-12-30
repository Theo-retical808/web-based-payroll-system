<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use Notifiable;

    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'status',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
        ];
    }

    public function storeAssignments(): HasMany
    {
        return $this->hasMany(StoreUser::class);
    }

    public function stores(): BelongsToMany
    {
        return $this->belongsToMany(Store::class, 'store_users')
            ->withPivot(['access_level', 'assigned_at'])
            ->withTimestamps();
    }

    public function employeeProfile(): HasOne
    {
        return $this->hasOne(Employee::class)->withoutGlobalScope('store_tenant');
    }

    public function auditLogs(): HasMany
    {
        return $this->hasMany(AuditLog::class);
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function isClient(): bool
    {
        return $this->role === 'client';
    }

    public function isEmployee(): bool
    {
        return $this->role === 'employee';
    }

    public function isActive(): bool
    {
        return $this->status === 'active';
    }

    public function getActiveStoreIdAttribute(): ?int
    {
        if ($this->isAdmin()) {
            return null;
        }

        if ($this->isClient()) {
            $sessionStoreId = app()->bound('session') ? session('active_store_id') : null;
            if ($sessionStoreId) {
                $allowed = $this->storeAssignments()
                    ->where('store_id', $sessionStoreId)
                    ->whereHas('store', fn ($q) => $q->where('status', 'active'))
                    ->exists();
                if ($allowed) {
                    return (int) $sessionStoreId;
                }
            }

            $assignment = $this->storeAssignments()
                ->whereHas('store', fn ($q) => $q->where('status', 'active'))
                ->orderBy('id')
                ->first();

            return $assignment?->store_id ? (int) $assignment->store_id : null;
        }

        if ($this->isEmployee()) {
            $employee = $this->employeeProfile()->first(['store_id']);

            return $employee?->store_id ? (int) $employee->store_id : null;
        }

        return null;
    }

    public function activeStore(): ?Store
    {
        $storeId = $this->active_store_id;

        return $storeId ? Store::find($storeId) : null;
    }

    public function getInitialsAttribute(): string
    {
        $parts = preg_split('/\s+/', trim($this->name)) ?: [];
        $initials = collect($parts)->take(2)->map(fn ($p) => mb_strtoupper(mb_substr($p, 0, 1)))->implode('');

        return $initials ?: 'U';
    }
}
