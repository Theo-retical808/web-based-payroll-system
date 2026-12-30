@extends('layouts.app')
@section('title', 'Payroll Periods')
@section('page-title', 'Payroll Periods & Cutoffs')

@section('content')
<div class="space-y-6" x-data="{ showCreate: false }">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <p class="text-sm text-slate-600">Create weekly, semi-monthly, or monthly payroll cutoffs. Locked periods are immutable (BR-04).</p>
        <button @click="showCreate = true" class="shrink-0 rounded-xl bg-teal-700 px-4 py-2.5 text-sm font-semibold text-white hover:bg-teal-800">+ New Payroll Period</button>
    </div>

    <div class="rounded-xl border border-gray-200 bg-white overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-200 text-sm">
            <thead class="bg-slate-50 text-xs uppercase text-slate-600">
                <tr>
                    <th class="px-4 py-3 text-left font-semibold">Date Range</th>
                    <th class="px-4 py-3 text-left font-semibold">Cutoff Type</th>
                    <th class="px-4 py-3 text-center font-semibold">Records</th>
                    <th class="px-4 py-3 text-right font-semibold">Total Gross</th>
                    <th class="px-4 py-3 text-right font-semibold">Total Net</th>
                    <th class="px-4 py-3 text-center font-semibold">Status</th>
                    <th class="px-4 py-3 text-right font-semibold">Action</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @forelse ($periods as $p)
                    <tr class="hover:bg-slate-50">
                        <td class="px-4 py-3 font-semibold text-slate-900">{{ $p->label() }}</td>
                        <td class="px-4 py-3 text-slate-600">{{ $p->cutoffLabel() }}</td>
                        <td class="px-4 py-3 text-center">{{ $p->payroll_records_count }}</td>
                        <td class="px-4 py-3 text-right tabular-nums">₱{{ number_format((float)$p->payroll_records_sum_gross_pay, 2) }}</td>
                        <td class="px-4 py-3 text-right font-bold text-teal-800 tabular-nums">₱{{ number_format((float)$p->payroll_records_sum_net_pay, 2) }}</td>
                        <td class="px-4 py-3 text-center"><x-badge :status="$p->status" size="sm" /></td>
                        <td class="px-4 py-3 text-right">
                            <a href="{{ route('payroll.records', $p) }}" class="rounded-lg bg-[#0b1f33] px-3 py-1.5 text-xs font-semibold text-white hover:bg-[#163653]">
                                {{ $p->isLocked() ? 'View Sheet' : 'Process Sheet' }} →
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="px-4 py-8 text-center text-gray-500">No payroll periods yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{ $periods->links() }}

    <div x-show="showCreate" style="display:none" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4" @click.self="showCreate = false">
        <div class="w-full max-w-md rounded-2xl bg-white p-6 shadow-xl">
            <h3 class="text-lg font-bold text-slate-900">Create Payroll Period</h3>
            <form method="POST" action="{{ route('payroll.periods.store') }}" class="mt-4 space-y-3">
                @csrf
                <div class="grid grid-cols-2 gap-3">
                    <div><label class="block text-xs font-semibold text-slate-700 mb-1">Period Start</label><input type="date" name="period_start" required class="w-full"></div>
                    <div><label class="block text-xs font-semibold text-slate-700 mb-1">Period End</label><input type="date" name="period_end" required class="w-full"></div>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Cutoff Type</label>
                    <select name="cutoff_type" class="w-full">
                        <option value="weekly">Weekly</option>
                        <option value="semi_monthly" selected>Semi-Monthly</option>
                        <option value="monthly">Monthly</option>
                    </select>
                </div>
                <div class="flex justify-end gap-2 pt-3">
                    <button type="button" @click="showCreate = false" class="rounded-xl border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-700">Cancel</button>
                    <button type="submit" class="rounded-xl bg-teal-700 px-4 py-2 text-sm font-semibold text-white hover:bg-teal-800">Create Draft</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
