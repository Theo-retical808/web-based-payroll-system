@extends('layouts.app')
@section('title', 'Store Dashboard')
@section('page-title', ($store?->store_name ?? 'Store').' Dashboard')

@section('content')
<div class="space-y-6">
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <x-stat-card title="Active Employees" :value="$activeEmployees" :subtitle="$archivedEmployees.' archived'" color="primary" />
        <x-stat-card title="Present Today" :value="$presentToday" :subtitle="$lateToday.' late arrival(s)'" color="success" />
        <x-stat-card title="DTR Exceptions" :value="$exceptionCount" subtitle="Unclosed shifts to resolve" :color="$exceptionCount > 0 ? 'danger' : 'success'" />
        <x-stat-card title="Wage Schemes / Shifts" :value="$wageSchemeCount.' / '.$scheduleCount" subtitle="Client-configured rules" color="info" />
    </div>

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
        <section class="lg:col-span-2 rounded-xl border border-gray-200 bg-white p-5">
            <div class="flex items-center justify-between mb-4">
                <div>
                    <h2 class="text-sm font-semibold text-gray-900">14-Day Attendance Trend</h2>
                    <p class="text-xs text-gray-500">On-time QR scans, late arrivals, and manual fallbacks</p>
                </div>
                @if ($store)
                    <a href="{{ route('kiosk.show', $store->store_code) }}" target="_blank" class="rounded-lg bg-teal-700 px-3 py-1.5 text-xs font-semibold text-white hover:bg-teal-800">Open QR Kiosk ↗</a>
                @endif
            </div>
            <div class="h-64">
                <canvas id="attendanceTrendChart"></canvas>
            </div>
        </section>

        <section class="rounded-xl border border-gray-200 bg-white overflow-hidden">
            <div class="flex items-center justify-between px-5 py-4 border-b border-gray-100">
                <h2 class="text-sm font-semibold text-gray-900">Payroll Periods</h2>
                <a href="{{ route('payroll.periods') }}" class="text-xs font-semibold text-teal-700 hover:underline">Manage →</a>
            </div>
            <div class="divide-y divide-gray-100">
                @forelse ($periods as $p)
                    <a href="{{ route('payroll.records', $p) }}" class="block px-5 py-3.5 hover:bg-slate-50">
                        <div class="flex items-center justify-between gap-2">
                            <p class="text-sm font-semibold text-gray-900 truncate">{{ $p->label() }}</p>
                            <x-badge :status="$p->status" size="sm" />
                        </div>
                        <p class="mt-1 text-xs text-gray-500">
                            {{ $p->cutoffLabel() }} · {{ $p->payroll_records_count }} employee(s) · Net ₱{{ number_format((float) $p->payroll_records_sum_net_pay, 2) }}
                        </p>
                    </a>
                @empty
                    <p class="px-5 py-6 text-sm text-gray-500">No payroll periods yet.</p>
                @endforelse
            </div>
        </section>
    </div>

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
        <section class="rounded-xl border border-gray-200 bg-white overflow-hidden">
            <div class="flex items-center justify-between px-5 py-4 border-b border-gray-100">
                <h2 class="text-sm font-semibold text-gray-900">Recent Timekeeping Logs</h2>
                <a href="{{ route('attendance.records') }}" class="text-xs font-semibold text-teal-700 hover:underline">View DTR →</a>
            </div>
            <div class="divide-y divide-gray-100">
                @forelse ($recentLogs as $log)
                    <div class="px-5 py-3 flex items-center justify-between gap-3 text-sm">
                        <div class="min-w-0">
                            <p class="font-semibold text-gray-900 truncate">{{ $log->employee?->full_name }} <span class="text-xs font-mono text-gray-500">({{ $log->employee?->employee_code }})</span></p>
                            <p class="text-xs text-gray-500">{{ $log->log_date->format('M j, Y') }} · In {{ $log->time_in?->format('h:i A') }} · Out {{ $log->time_out?->format('h:i A') ?? '—' }}</p>
                        </div>
                        <div class="flex items-center gap-1.5 shrink-0">
                            <x-badge :status="$log->method" size="sm" />
                            <x-badge :status="$log->statusLabel()" size="sm" />
                        </div>
                    </div>
                @empty
                    <p class="px-5 py-6 text-sm text-gray-500">No attendance logs yet.</p>
                @endforelse
            </div>
        </section>

        <section class="rounded-xl border border-gray-200 bg-white overflow-hidden">
            <div class="flex items-center justify-between px-5 py-4 border-b border-gray-100">
                <h2 class="text-sm font-semibold text-gray-900">Recent Store Audit Events</h2>
                <a href="{{ route('audit.index') }}" class="text-xs font-semibold text-teal-700 hover:underline">Audit log →</a>
            </div>
            <div class="divide-y divide-gray-100">
                @forelse ($recentAudits as $audit)
                    <div class="px-5 py-3 text-xs flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <p class="font-mono font-semibold text-teal-800">{{ $audit->action }}</p>
                            <p class="text-gray-600 truncate mt-0.5">{{ $audit->details }}</p>
                        </div>
                        <span class="shrink-0 text-gray-500 tabular-nums">{{ $audit->created_at?->diffForHumans() }}</span>
                    </div>
                @empty
                    <p class="px-5 py-6 text-sm text-gray-500">No store audit events yet.</p>
                @endforelse
            </div>
        </section>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const ctx = document.getElementById('attendanceTrendChart');
    if (!ctx || !window.Chart) return;
    new window.Chart(ctx, {
        type: 'bar',
        data: {
            labels: @js($chartLabels),
            datasets: [
                { label: 'On Time', data: @js($chartOnTime), backgroundColor: '#0d9488', borderRadius: 4 },
                { label: 'Late', data: @js($chartLate), backgroundColor: '#d97706', borderRadius: 4 },
                { label: 'Manual Fallback', data: @js($chartManual), backgroundColor: '#334e68', borderRadius: 4 }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: {
                x: { stacked: true, grid: { display: false } },
                y: { stacked: true, beginAtZero: true, ticks: { precision: 0 } }
            },
            plugins: { legend: { position: 'bottom' } }
        }
    });
});
</script>
@endpush
