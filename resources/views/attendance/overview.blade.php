@extends('layouts.app')
@section('title', 'Attendance Overview')
@section('page-title', 'Attendance Overview')

@section('content')
<div class="space-y-6">
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <x-stat-card title="Present Today" :value="$summary['present_today'].' / '.$summary['active_employees']" :subtitle="$summary['open_sessions_today'].' currently clocked in'" color="success" />
        <x-stat-card title="Late (This Month)" :value="$summary['late_this_month']" subtitle="Beyond grace period" color="warning" />
        <x-stat-card title="Open DTR Exceptions" :value="$summary['exceptions_open']" subtitle="Unclosed past sessions" :color="$summary['exceptions_open'] > 0 ? 'danger' : 'success'" />
        <x-stat-card title="Manual Fallbacks / OT" :value="$summary['manual_this_month'].' / '.$summary['ot_pending']" subtitle="Manual logs · OT pending" color="info" />
    </div>

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
        <section class="lg:col-span-2 rounded-xl border border-gray-200 bg-white p-5">
            <div class="flex items-center justify-between mb-4">
                <h2 class="text-sm font-semibold text-gray-900">14-Day Attendance Summary</h2>
                @if ($store)
                    <a href="{{ route('kiosk.show', $store->store_code) }}" target="_blank" class="rounded-lg bg-teal-700 px-3 py-1.5 text-xs font-semibold text-white hover:bg-teal-800">Launch Camera Kiosk ↗</a>
                @endif
            </div>
            <div class="h-64"><canvas id="attOverviewChart"></canvas></div>
        </section>

        <section class="rounded-xl border border-gray-200 bg-white overflow-hidden">
            <div class="flex items-center justify-between px-5 py-4 border-b border-gray-100">
                <h2 class="text-sm font-semibold text-gray-900">Today's Live Roster</h2>
                <a href="{{ route('attendance.adjustments') }}" class="text-xs font-semibold text-teal-700 hover:underline">Exceptions →</a>
            </div>
            <div class="divide-y divide-gray-100 max-h-72 overflow-y-auto">
                @forelse ($todayLogs as $log)
                    <div class="px-5 py-3 flex items-center justify-between text-xs">
                        <div>
                            <p class="font-semibold text-slate-900">{{ $log->employee?->full_name }}</p>
                            <p class="text-slate-500">In {{ $log->time_in?->format('h:i A') }} · Out {{ $log->time_out?->format('h:i A') ?? 'Active' }}</p>
                        </div>
                        <x-badge :status="$log->statusLabel()" size="sm" />
                    </div>
                @empty
                    <p class="px-5 py-8 text-center text-sm text-gray-500">No scans recorded today yet.</p>
                @endforelse
            </div>
        </section>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const ctx = document.getElementById('attOverviewChart');
    if (!ctx || !window.Chart) return;
    new window.Chart(ctx, {
        type: 'line',
        data: {
            labels: @js($chartLabels),
            datasets: [
                { label: 'Total Logs', data: @js($chartPresent), borderColor: '#0d9488', backgroundColor: 'rgba(13,148,136,0.12)', fill: true, tension: 0.3 },
                { label: 'Late', data: @js($chartLate), borderColor: '#d97706', backgroundColor: 'rgba(217,119,6,0.08)', fill: true, tension: 0.3 }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: { y: { beginAtZero: true, ticks: { precision: 0 } } },
            plugins: { legend: { position: 'bottom' } }
        }
    });
});
</script>
@endpush
