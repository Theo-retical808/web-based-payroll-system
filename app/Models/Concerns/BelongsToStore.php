<?php

namespace App\Models\Concerns;

use App\Models\Store;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Auth;

trait BelongsToStore
{
    public static function bootBelongsToStore(): void
    {
        static::addGlobalScope('store_tenant', function (Builder $builder) {
            if (! Auth::check()) {
                return;
            }

            $user = Auth::user();

            // BR-06: System Admin is strictly blocked at the query level from
            // viewing or altering store-level wage rates, employees, attendance, or payroll records.
            if ($user->isAdmin()) {
                $builder->whereRaw('1 = 0');

                return;
            }

            // BR-05: Strict tenant isolation for Client and Employee roles.
            $storeId = $user->active_store_id;

            if (! $storeId) {
                $builder->whereRaw('1 = 0');

                return;
            }

            $builder->where($builder->getModel()->getTable().'.store_id', $storeId);
        });

        static::creating(function ($model) {
            if (empty($model->store_id) && Auth::check() && ! Auth::user()->isAdmin()) {
                $model->store_id = Auth::user()->active_store_id;
            }
        });
    }

    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class);
    }
}
