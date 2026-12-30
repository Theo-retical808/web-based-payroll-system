@extends('layouts.app')
@section('title', 'Employee Portal')
@section('page-title', 'My Badge & Overview')

@section('content')
<div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
    <section class="rounded-2xl border border-gray-200 bg-white p-6 text-center space-y-4">
        <div>
            <p class="text-xs font-semibold uppercase tracking-wider text-teal-700">{{ $employee->store->store_name }}</p>
            <h2 class="mt-1 text-xl font-bold text-slate-900">{{ $employee->full_name }}</h2>
            <p class="text-xs font-mono text-slate-500">{{ $employee->employee_code }} · {{ $employee->position }}</p>
        </div>
        <div class="mx-auto inline-block rounded-2xl border border-slate-200 bg-white p-3 shadow-sm">
            {!! $qrSvg !!}
        </div>
        <p class="text-xs text-slate-500">Present this QR badge at the store camera kiosk to record Time In / Time Out.</p>
        <div class="rounded-xl bg-slate-50 p-3 text-xs text-left space-y-1">
            <div class="flex justify-between"><span class="text-slate-500">Assigned Shift</span><strong class="text-slate-800">{{ $employee->workSchedule?->shift_name }}</strong></div>
            <div class="flex justify-between"><span class="text-slate-500">Schedule</span><strong class="text-slate-800">{{ \Carbon\Carbon::parse($employee->workSchedule?->time_in)->format('h:i A') }} – {{ \Carbon\Carbon::parse($employee->workSchedule?->time_out)->format('h:i A') }}</strong></div>
        </div>
    </section>

    <div class="lg:col-span-2 space-y-6">
        <section class="rounded-xl border border-gray-200 bg-white overflow-hidden">
            <div class="flex items-center justify-between px-5 py-4 border-b border-gray-100">
                <h3 class="text-sm font-semibold text-gray-900">Recent Attendance</h3>
                <a href="{{ route('portal.attendance') }}" class="text-xs font-semibold text-teal-700 hover:underline">Full history →</a>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-100 text-xs">
                    <thead class="bg-slate-50 text-slate-600">
                        <tr><th class="px-4 py-2 text-left">Date</th><th class="px-4 py-2 text-left">In / Out</th><th class="px-4 py-2 text-right">Reg / OT</th><th class="px-4 py-2 text-center">Status</th></tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse ($recentLogs as $log)
                            <tr>
                                <td class="px-4 py-2.5 whitespace-nowrap">{{ $log->log_date->format('M j, Y') }}</td>
                                <td class="px-4 py-2.5 whitespace-nowrap">{{ $log->time_in?->format('h:i A') }} – {{ $log->time_out?->format('h:i A') ?? '—' }}</td>
                                <td class="px-4 py-2.5 text-right tabular-nums">{{ number_format((float)$log->regular_hrs, 2) }}h / {{ number_format((float)$log->ot_hrs, 2) }}h</td>
                                <td class="px-4 py-2.5 text-center"><x-badge :status="$log->statusLabel()" size="sm" /></td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="px-4 py-6 text-center text-gray-500">No attendance logs yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        <section class="rounded-xl border border-gray-200 bg-white overflow-hidden">
            <div class="flex items-center justify-between px-5 py-4 border-b border-gray-100">
                <h3 class="text-sm font-semibold text-gray-900">Finalized Payslips</h3>
                <a href="{{ route('portal.payslips') }}" class="text-xs font-semibold text-teal-700 hover:underline">All payslips →</a>
            </div>
            <div class="divide-y divide-gray-100">
                @forelse ($payslips as $pr)
                    <div class="px-5 py-3.5 flex items-center justify-between text-sm">
                        <div>
                            <p class="font-semibold text-slate-900">{{ $pr->payrollPeriod->label() }}</p>
                            <p class="text-xs text-slate-500">{{ $pr->payrollPeriod->cutoffLabel() }} · Net <strong class="text-teal-800">₱{{ number_format((float)$pr->net_pay, 2) }}</strong></p>
                        </div>
                        <div class="flex gap-2">
                            <a href="{{ route('portal.payslips.show', $pr) }}" class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-100">View</a>
                            <a href="{{ route('portal.payslips.pdf', $pr) }}" class="rounded-lg bg-teal-700 px-3 py-1.5 text-xs font-semibold text-white hover:bg-teal-800">PDF</a>
                        </div>
                    </div>
                @empty
                    <p class="px-5 py-6 text-center text-sm text-gray-500">No finalized payslips released yet.</p>
                @endforelse
            </div>
        </section>
    </div>
</div>
@endsection
