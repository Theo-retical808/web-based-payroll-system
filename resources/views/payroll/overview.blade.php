@extends('layouts.app')
@section('title', 'Payroll Overview')
@section('page-title', 'Payroll Overview')

@section('content')
<div class="space-y-6">
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <x-stat-card title="Total Disbursed (Locked)" :value="'₱'.number_format($totalDisbursed, 2)" subtitle="Immutable finalized cutoffs" color="success" />
        <x-stat-card title="Latest Net Payroll" :value="'₱'.number_format((float)($latest?->payroll_records_sum_net_pay ?? 0), 2)" :subtitle="$latest?->label() ?? 'No periods yet'" color="primary" />
        <x-stat-card title="Draft Periods" :value="$draftCount" subtitle="Open for vale edits & recalc" color="warning" />
        <x-stat-card title="Locked Periods" :value="$lockedCount" subtitle="Read-only (BR-04)" color="info" />
    </div>

    <div class="flex justify-end">
        <a href="{{ route('payroll.periods') }}" class="rounded-xl bg-teal-700 px-4 py-2.5 text-sm font-semibold text-white hover:bg-teal-800">Manage Payroll Periods →</a>
    </div>

    <div class="rounded-xl border border-gray-200 bg-white overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-200 text-sm">
            <thead class="bg-slate-50 text-xs uppercase text-slate-600">
                <tr>
                    <th class="px-4 py-3 text-left font-semibold">Period</th>
                    <th class="px-4 py-3 text-left font-semibold">Cutoff</th>
                    <th class="px-4 py-3 text-right font-semibold">Gross</th>
                    <th class="px-4 py-3 text-right font-semibold">SSS</th>
                    <th class="px-4 py-3 text-right font-semibold">PhilHealth</th>
                    <th class="px-4 py-3 text-right font-semibold">Pag-IBIG</th>
                    <th class="px-4 py-3 text-right font-semibold">Vale</th>
                    <th class="px-4 py-3 text-right font-semibold">Net Pay</th>
                    <th class="px-4 py-3 text-center font-semibold">Status</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @forelse ($periods as $p)
                    <tr class="hover:bg-slate-50">
                        <td class="px-4 py-3 font-semibold"><a href="{{ route('payroll.records', $p) }}" class="text-teal-800 hover:underline">{{ $p->label() }}</a></td>
                        <td class="px-4 py-3 text-slate-600">{{ $p->cutoffLabel() }}</td>
                        <td class="px-4 py-3 text-right tabular-nums">₱{{ number_format((float)$p->payroll_records_sum_gross_pay, 2) }}</td>
                        <td class="px-4 py-3 text-right tabular-nums">₱{{ number_format((float)$p->payroll_records_sum_sss_ded, 2) }}</td>
                        <td class="px-4 py-3 text-right tabular-nums">₱{{ number_format((float)$p->payroll_records_sum_philhealth_ded, 2) }}</td>
                        <td class="px-4 py-3 text-right tabular-nums">₱{{ number_format((float)$p->payroll_records_sum_pagibig_ded, 2) }}</td>
                        <td class="px-4 py-3 text-right tabular-nums">₱{{ number_format((float)$p->payroll_records_sum_cash_advance, 2) }}</td>
                        <td class="px-4 py-3 text-right font-bold text-slate-900 tabular-nums">₱{{ number_format((float)$p->payroll_records_sum_net_pay, 2) }}</td>
                        <td class="px-4 py-3 text-center"><x-badge :status="$p->status" size="sm" /></td>
                    </tr>
                @empty
                    <tr><td colspan="9" class="px-4 py-8 text-center text-gray-500">No payroll periods yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
