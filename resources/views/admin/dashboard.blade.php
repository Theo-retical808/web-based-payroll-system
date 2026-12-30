@extends('layouts.app')
@section('title', 'Platform Overview')
@section('page-title', 'Platform Administration')

@section('content')
<div class="space-y-6">
    <div class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900 flex items-center justify-between gap-4">
        <div>
            <span class="font-semibold">RA 10173 Privacy Boundary Active:</span>
            Store-level wage rates, employee 201 profiles, attendance logs, and payroll records are hidden and middleware-blocked from this role.
        </div>
        <x-badge status="admin" />
    </div>

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <x-stat-card title="Total Store Tenants" :value="$stats['total_stores']" :subtitle="$stats['active_stores'].' active · '.$stats['suspended_stores'].' suspended'" color="primary" />
        <x-stat-card title="Active Stores" :value="$stats['active_stores']" subtitle="Isolated tenant spaces" color="success" />
        <x-stat-card title="Client Accounts" :value="$stats['client_accounts']" :subtitle="$stats['active_clients'].' active owners/managers'" color="info" />
        <x-stat-card title="Audit Events Today" :value="$stats['audit_events_today']" subtitle="Immutable compliance log" color="warning" />
    </div>

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
        <section class="rounded-xl border border-gray-200 bg-white overflow-hidden">
            <div class="flex items-center justify-between px-5 py-4 border-b border-gray-100">
                <h2 class="text-sm font-semibold text-gray-900">Registered Store Tenants</h2>
                <a href="{{ route('admin.stores.index') }}" class="text-xs font-semibold text-teal-700 hover:underline">Manage all →</a>
            </div>
            <div class="divide-y divide-gray-100">
                @forelse ($stores as $store)
                    <div class="flex items-center justify-between px-5 py-3.5 text-sm">
                        <div class="min-w-0">
                            <p class="font-semibold text-gray-900 truncate">{{ $store->store_name }}</p>
                            <p class="text-xs text-gray-500">{{ $store->store_code }} · {{ $store->business_type }} · {{ $store->store_users_count }} assigned user(s)</p>
                        </div>
                        <x-badge :status="$store->status" />
                    </div>
                @empty
                    <p class="px-5 py-6 text-sm text-gray-500">No stores registered yet.</p>
                @endforelse
            </div>
        </section>

        <section class="rounded-xl border border-gray-200 bg-white overflow-hidden">
            <div class="flex items-center justify-between px-5 py-4 border-b border-gray-100">
                <h2 class="text-sm font-semibold text-gray-900">Recent Global Audit Activity</h2>
                <a href="{{ route('admin.audit.index') }}" class="text-xs font-semibold text-teal-700 hover:underline">Full trail →</a>
            </div>
            <div class="divide-y divide-gray-100">
                @forelse ($recentAudits as $log)
                    <div class="px-5 py-3 text-xs flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <p class="font-semibold text-gray-900">{{ $log->action }}</p>
                            <p class="text-gray-600 truncate">{{ $log->user?->email ?? 'System/Kiosk' }} · {{ $log->target_table }}@if($log->target_id) #{{ $log->target_id }}@endif</p>
                        </div>
                        <span class="shrink-0 text-gray-500 tabular-nums">{{ $log->created_at?->diffForHumans() }}</span>
                    </div>
                @empty
                    <p class="px-5 py-6 text-sm text-gray-500">No audit entries recorded yet.</p>
                @endforelse
            </div>
        </section>
    </div>
</div>
@endsection
