@extends('layouts.app')
@section('title', 'Payslip — '.$record->employee->employee_code)
@section('page-title', 'Employee Payslip')

@section('content')
@php
    $isPortal = $portalMode ?? false;
    $backUrl = $isPortal ? route('portal.payslips') : route('payroll.records', $record->payrollPeriod);
    $pdfUrl = $isPortal ? route('portal.payslips.pdf', $record) : route('payroll.payslip.pdf', $record);
@endphp

<div class="mx-auto max-w-3xl space-y-4">
    <div class="no-print flex flex-wrap items-center justify-between gap-2">
        <a href="{{ $backUrl }}" class="text-sm font-semibold text-teal-700 hover:underline">← Back</a>
        <div class="flex gap-2">
            <a href="{{ $pdfUrl }}" class="rounded-xl bg-teal-700 px-4 py-2 text-sm font-semibold text-white hover:bg-teal-800">Download PDF (Dompdf)</a>
            <button onclick="window.print()" class="rounded-xl bg-[#0b1f33] px-4 py-2 text-sm font-semibold text-white hover:bg-[#163653]">Print</button>
        </div>
    </div>

    <article class="payslip-container rounded-2xl border border-gray-200 bg-white p-6 sm:p-10 shadow-sm space-y-6">
        <header class="flex items-start justify-between border-b border-gray-200 pb-5">
            <div>
                <h1 class="text-2xl font-bold text-[#0b1f33]">{{ $record->store->store_name }}</h1>
                <p class="text-xs text-slate-600 mt-0.5">{{ $record->store->address }}</p>
                <p class="text-xs font-mono text-slate-500 mt-0.5">Store Code: {{ $record->store->store_code }}</p>
            </div>
            <div class="text-right">
                <p class="text-xs font-semibold uppercase tracking-wider text-teal-700">Employee Payslip</p>
                <p class="text-sm font-semibold text-slate-900 mt-1">{{ $record->payrollPeriod->label() }}</p>
                <p class="text-xs text-slate-500">{{ $record->payrollPeriod->cutoffLabel() }}</p>
                <div class="mt-2"><x-badge :status="$record->payrollPeriod->status" size="sm" /></div>
            </div>
        </header>

        <section class="grid gap-3 border-b border-gray-200 pb-5 text-sm sm:grid-cols-2">
            <div><span class="text-slate-500">Employee:</span> <strong class="text-slate-900">{{ $record->employee->full_name }}</strong></div>
            <div><span class="text-slate-500">Employee ID:</span> <strong class="font-mono text-slate-900">{{ $record->employee->employee_code }}</strong></div>
            <div><span class="text-slate-500">Position:</span> {{ $record->employee->position }}</div>
            <div><span class="text-slate-500">Wage Scheme:</span> {{ $record->employee->wageScheme?->scheme_name }} ({{ ucfirst($record->employee->wageScheme?->pay_basis) }})</div>
            <div><span class="text-slate-500">Base Rate:</span> ₱{{ number_format((float)$record->employee->wageScheme?->base_rate, 2) }}</div>
            <div><span class="text-slate-500">Shift:</span> {{ $record->employee->workSchedule?->shift_name }}</div>
            <div><span class="text-slate-500">Regular / OT Hours:</span> {{ number_format((float)$record->regular_hrs, 2) }}h / {{ number_format((float)$record->ot_hrs, 2) }}h</div>
            <div><span class="text-slate-500">Late / Undertime:</span> {{ $record->late_mins }}m / {{ $record->undertime_mins }}m</div>
        </section>

        <div class="grid gap-6 sm:grid-cols-2">
            <section class="space-y-2 text-sm">
                <h3 class="font-bold text-slate-900 border-b border-slate-200 pb-1.5">Earnings</h3>
                <div class="flex justify-between"><span>Regular Pay</span><span class="tabular-nums">₱{{ number_format((float)$record->regular_pay, 2) }}</span></div>
                <div class="flex justify-between"><span>Overtime Pay ({{ number_format((float)$record->employee->wageScheme?->ot_multiplier, 2) }}×)</span><span class="tabular-nums">₱{{ number_format((float)$record->ot_pay, 2) }}</span></div>
                <div class="flex justify-between border-t border-slate-200 pt-2 font-bold text-slate-900"><span>Gross Pay</span><span class="tabular-nums">₱{{ number_format((float)$record->gross_pay, 2) }}</span></div>
            </section>

            <section class="space-y-2 text-sm">
                <h3 class="font-bold text-slate-900 border-b border-slate-200 pb-1.5">Deductions</h3>
                <div class="flex justify-between"><span>SSS (EE)</span><span class="tabular-nums">₱{{ number_format((float)$record->sss_ded, 2) }}</span></div>
                <div class="flex justify-between"><span>PhilHealth (EE)</span><span class="tabular-nums">₱{{ number_format((float)$record->philhealth_ded, 2) }}</span></div>
                <div class="flex justify-between"><span>Pag-IBIG (EE)</span><span class="tabular-nums">₱{{ number_format((float)$record->pagibig_ded, 2) }}</span></div>
                <div class="flex justify-between"><span>Cash Advance (Vale)</span><span class="tabular-nums">₱{{ number_format((float)$record->cash_advance, 2) }}</span></div>
                <div class="flex justify-between border-t border-slate-200 pt-2 font-bold text-rose-800"><span>Total Deductions</span><span class="tabular-nums">₱{{ number_format($record->totalDeductions(), 2) }}</span></div>
            </section>
        </div>

        <section class="rounded-xl bg-[#0b1f33] px-6 py-4 text-white flex items-center justify-between">
            <span class="text-sm font-semibold uppercase tracking-wider text-teal-200">Net Take-Home Pay</span>
            <span class="text-2xl font-bold tabular-nums">₱{{ number_format((float)$record->net_pay, 2) }}</span>
        </section>

        <footer class="grid grid-cols-2 gap-8 pt-6 text-xs text-slate-500">
            <div class="border-t border-slate-300 pt-2 text-center">Prepared By (Store Owner / Manager)</div>
            <div class="border-t border-slate-300 pt-2 text-center">Received By ({{ $record->employee->full_name }})</div>
        </footer>
    </article>
</div>
@endsection
