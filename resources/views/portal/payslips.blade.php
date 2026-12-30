@extends('layouts.app')
@section('title', 'My Payslips')
@section('page-title', 'My Finalized Payslips')

@section('content')
<div class="space-y-4">
    <div class="rounded-xl border border-gray-200 bg-white overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-200 text-sm">
            <thead class="bg-slate-50 text-xs uppercase text-slate-600">
                <tr>
                    <th class="px-4 py-3 text-left">Payroll Period</th>
                    <th class="px-4 py-3 text-left">Cutoff</th>
                    <th class="px-4 py-3 text-right">Gross Pay</th>
                    <th class="px-4 py-3 text-right">Total Deductions</th>
                    <th class="px-4 py-3 text-right">Net Pay</th>
                    <th class="px-4 py-3 text-right">Action</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @forelse ($records as $pr)
                    <tr class="hover:bg-slate-50">
                        <td class="px-4 py-3 font-semibold text-slate-900">{{ $pr->payrollPeriod->label() }}</td>
                        <td class="px-4 py-3 text-slate-600">{{ $pr->payrollPeriod->cutoffLabel() }}</td>
                        <td class="px-4 py-3 text-right tabular-nums">₱{{ number_format((float)$pr->gross_pay, 2) }}</td>
                        <td class="px-4 py-3 text-right tabular-nums text-rose-700">₱{{ number_format($pr->totalDeductions(), 2) }}</td>
                        <td class="px-4 py-3 text-right font-bold tabular-nums text-teal-800">₱{{ number_format((float)$pr->net_pay, 2) }}</td>
                        <td class="px-4 py-3 text-right space-x-2 whitespace-nowrap">
                            <a href="{{ route('portal.payslips.show', $pr) }}" class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-100">View</a>
                            <a href="{{ route('portal.payslips.pdf', $pr) }}" class="rounded-lg bg-teal-700 px-3 py-1.5 text-xs font-semibold text-white hover:bg-teal-800">Download PDF</a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-4 py-8 text-center text-gray-500">No finalized payslips released yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $records->links() }}
</div>
@endsection
