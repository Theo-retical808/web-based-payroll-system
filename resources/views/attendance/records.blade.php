@extends('layouts.app')
@section('title', 'DTR Logs')
@section('page-title', 'Daily Time Record (DTR) Logs')

@section('content')
<div class="space-y-5">
    <form method="GET" class="flex flex-wrap items-center gap-2">
        <input type="text" name="search" value="{{ request('search') }}" placeholder="Employee name or code..." class="w-56">
        <select name="method">
            <option value="">All Methods</option>
            <option value="qr" @selected(request('method') === 'qr')>QR Scan</option>
            <option value="manual_fallback" @selected(request('method') === 'manual_fallback')>Manual Fallback</option>
        </select>
        <select name="filter">
            <option value="">All Logs</option>
            <option value="late" @selected(request('filter') === 'late')>Late Only</option>
            <option value="exceptions" @selected(request('filter') === 'exceptions')>Exceptions Only</option>
        </select>
        <input type="date" name="from" value="{{ request('from') }}">
        <input type="date" name="to" value="{{ request('to') }}">
        <button type="submit" class="rounded-xl bg-[#0b1f33] px-4 py-2.5 text-sm font-semibold text-white hover:bg-[#163653]">Apply</button>
    </form>

    <div class="rounded-xl border border-gray-200 bg-white overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-200 text-xs">
            <thead class="bg-slate-50 uppercase text-slate-600">
                <tr>
                    <th class="px-3 py-3 text-left font-semibold">Date</th>
                    <th class="px-3 py-3 text-left font-semibold">Employee</th>
                    <th class="px-3 py-3 text-left font-semibold">Time In</th>
                    <th class="px-3 py-3 text-left font-semibold">Time Out</th>
                    <th class="px-3 py-3 text-center font-semibold">Method</th>
                    <th class="px-3 py-3 text-right font-semibold">Reg Hrs</th>
                    <th class="px-3 py-3 text-right font-semibold">Late (m)</th>
                    <th class="px-3 py-3 text-right font-semibold">UT (m)</th>
                    <th class="px-3 py-3 text-right font-semibold">OT Hrs</th>
                    <th class="px-3 py-3 text-center font-semibold">Status</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @forelse ($logs as $log)
                    <tr class="hover:bg-slate-50">
                        <td class="px-3 py-2.5 whitespace-nowrap tabular-nums">{{ $log->log_date->format('Y-m-d') }}</td>
                        <td class="px-3 py-2.5">
                            <p class="font-semibold text-slate-900">{{ $log->employee?->full_name }}</p>
                            <p class="font-mono text-[11px] text-slate-500">{{ $log->employee?->employee_code }}</p>
                        </td>
                        <td class="px-3 py-2.5 whitespace-nowrap tabular-nums">{{ $log->time_in?->format('h:i A') }}</td>
                        <td class="px-3 py-2.5 whitespace-nowrap tabular-nums">{{ $log->time_out?->format('h:i A') ?? '—' }}</td>
                        <td class="px-3 py-2.5 text-center"><x-badge :status="$log->method" size="sm" /></td>
                        <td class="px-3 py-2.5 text-right tabular-nums">{{ number_format((float)$log->regular_hrs, 2) }}</td>
                        <td class="px-3 py-2.5 text-right tabular-nums {{ $log->late_mins > 0 ? 'font-semibold text-amber-700' : 'text-slate-400' }}">{{ $log->late_mins }}</td>
                        <td class="px-3 py-2.5 text-right tabular-nums {{ $log->undertime_mins > 0 ? 'font-semibold text-rose-700' : 'text-slate-400' }}">{{ $log->undertime_mins }}</td>
                        <td class="px-3 py-2.5 text-right tabular-nums">
                            {{ number_format((float)$log->ot_hrs, 2) }}
                            @if ($log->ot_hrs > 0)
                                <span class="ml-1 text-[10px] font-semibold {{ $log->ot_approved ? 'text-emerald-700' : 'text-amber-600' }}">{{ $log->ot_approved ? '✓' : '?' }}</span>
                            @endif
                        </td>
                        <td class="px-3 py-2.5 text-center"><x-badge :status="$log->statusLabel()" size="sm" /></td>
                    </tr>
                @empty
                    <tr><td colspan="10" class="px-4 py-8 text-center text-gray-500">No attendance logs match your filters.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{ $logs->links() }}
</div>
@endsection
