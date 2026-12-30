@extends('layouts.app')
@section('title', 'My Attendance')
@section('page-title', 'My Attendance History')

@section('content')
<div class="space-y-4">
    <div class="rounded-xl border border-gray-200 bg-white overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-200 text-xs">
            <thead class="bg-slate-50 uppercase text-slate-600">
                <tr>
                    <th class="px-4 py-3 text-left">Date</th>
                    <th class="px-4 py-3 text-left">Time In</th>
                    <th class="px-4 py-3 text-left">Time Out</th>
                    <th class="px-4 py-3 text-center">Method</th>
                    <th class="px-4 py-3 text-right">Reg Hrs</th>
                    <th class="px-4 py-3 text-right">Late (m)</th>
                    <th class="px-4 py-3 text-right">UT (m)</th>
                    <th class="px-4 py-3 text-right">OT Hrs</th>
                    <th class="px-4 py-3 text-center">Status</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @forelse ($logs as $log)
                    <tr>
                        <td class="px-4 py-2.5 whitespace-nowrap">{{ $log->log_date->format('M j, Y') }}</td>
                        <td class="px-4 py-2.5 whitespace-nowrap tabular-nums">{{ $log->time_in?->format('h:i A') }}</td>
                        <td class="px-4 py-2.5 whitespace-nowrap tabular-nums">{{ $log->time_out?->format('h:i A') ?? '—' }}</td>
                        <td class="px-4 py-2.5 text-center"><x-badge :status="$log->method" size="sm" /></td>
                        <td class="px-4 py-2.5 text-right tabular-nums">{{ number_format((float)$log->regular_hrs, 2) }}</td>
                        <td class="px-4 py-2.5 text-right tabular-nums">{{ $log->late_mins }}</td>
                        <td class="px-4 py-2.5 text-right tabular-nums">{{ $log->undertime_mins }}</td>
                        <td class="px-4 py-2.5 text-right tabular-nums">{{ number_format((float)$log->ot_hrs, 2) }}</td>
                        <td class="px-4 py-2.5 text-center"><x-badge :status="$log->statusLabel()" size="sm" /></td>
                    </tr>
                @empty
                    <tr><td colspan="9" class="px-4 py-8 text-center text-gray-500">No attendance history yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $logs->links() }}
</div>
@endsection
