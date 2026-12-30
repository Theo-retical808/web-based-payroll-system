@extends('layouts.app')
@section('title', $employee->full_name)
@section('page-title', 'Employee 201 · '.$employee->employee_code)

@section('content')
<div class="space-y-6">
    <div class="no-print flex items-center justify-between">
        <a href="{{ route('employees.index') }}" class="text-sm font-semibold text-teal-700 hover:underline">← Back to Employees</a>
        <x-badge :status="$employee->status" />
    </div>

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
        {{-- QR Badge Card --}}
        <section class="rounded-xl border border-gray-200 bg-white p-5 text-center space-y-4">
            <div>
                <p class="text-xs font-semibold uppercase tracking-wider text-teal-700">Encrypted Attendance Badge</p>
                <h2 class="mt-1 text-lg font-bold text-slate-900">{{ $employee->full_name }}</h2>
                <p class="text-xs font-mono text-slate-500">{{ $employee->employee_code }} · {{ $employee->position }}</p>
            </div>
            <div class="mx-auto inline-block rounded-2xl border border-slate-200 bg-white p-3 shadow-sm">
                {!! $qrSvg !!}
            </div>
            <p class="text-[11px] font-mono text-slate-500 break-all bg-slate-50 rounded-lg px-2.5 py-2">{{ $rawToken }}</p>
            <p class="text-[11px] text-slate-400">Stored hash (SHA-256): <code class="break-all">{{ substr($employee->qr_token_hash, 0, 20) }}…</code></p>
            <div class="no-print flex flex-col gap-2 pt-2">
                <button onclick="window.print()" class="rounded-xl bg-[#0b1f33] px-4 py-2 text-sm font-semibold text-white hover:bg-[#163653]">Print QR Badge</button>
                <form method="POST" action="{{ route('employees.rotate-qr', $employee) }}" onsubmit="return confirm('Rotate QR token? The previous printed badge will immediately stop working.')">
                    @csrf
                    <button type="submit" class="w-full rounded-xl border border-amber-300 bg-amber-50 px-4 py-2 text-xs font-semibold text-amber-900 hover:bg-amber-100">Rotate / Regenerate QR Token</button>
                </form>
            </div>
        </section>

        {{-- 201 Profile Form --}}
        <section class="no-print lg:col-span-2 rounded-xl border border-gray-200 bg-white p-5 space-y-5">
            <h3 class="text-base font-bold text-slate-900">Digital 201 Profile & Assignment</h3>
            <form method="POST" action="{{ route('employees.update', $employee) }}" class="space-y-4">
                @csrf @method('PUT')
                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                    <div><label class="block text-xs font-semibold text-slate-700 mb-1">Full Name</label><input type="text" name="full_name" value="{{ $employee->full_name }}" required class="w-full"></div>
                    <div><label class="block text-xs font-semibold text-slate-700 mb-1">Position</label><input type="text" name="position" value="{{ $employee->position }}" required class="w-full"></div>
                </div>
                <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Wage Scheme</label>
                        <select name="wage_scheme_id" class="w-full">
                            @foreach ($wageSchemes as $ws)
                                <option value="{{ $ws->id }}" @selected($ws->id === $employee->wage_scheme_id)>{{ $ws->scheme_name }} (₱{{ number_format((float)$ws->base_rate,2) }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Work Schedule</label>
                        <select name="schedule_id" class="w-full">
                            @foreach ($schedules as $sc)
                                <option value="{{ $sc->id }}" @selected($sc->id === $employee->schedule_id)>{{ $sc->shift_name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Status</label>
                        <select name="status" class="w-full">
                            <option value="active" @selected($employee->status === 'active')>Active</option>
                            <option value="archived" @selected($employee->status === 'archived')>Archived</option>
                        </select>
                    </div>
                </div>
                <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                    <div><label class="block text-xs font-semibold text-slate-700 mb-1">SSS No.</label><input type="text" name="sss_no" value="{{ $employee->sss_no }}" class="w-full"></div>
                    <div><label class="block text-xs font-semibold text-slate-700 mb-1">PhilHealth No.</label><input type="text" name="philhealth_no" value="{{ $employee->philhealth_no }}" class="w-full"></div>
                    <div><label class="block text-xs font-semibold text-slate-700 mb-1">Pag-IBIG No.</label><input type="text" name="pagibig_no" value="{{ $employee->pagibig_no }}" class="w-full"></div>
                </div>
                <div class="flex justify-end">
                    <button type="submit" class="rounded-xl bg-teal-700 px-5 py-2.5 text-sm font-semibold text-white hover:bg-teal-800">Update 201 Record</button>
                </div>
            </form>

            <div class="border-t border-slate-100 pt-4">
                <h4 class="text-sm font-semibold text-slate-900">Employee Self-Service Portal Login</h4>
                @if ($employee->user)
                    <p class="mt-1 text-sm text-slate-600">Linked account: <strong class="text-slate-900">{{ $employee->user->email }}</strong> <x-badge :status="$employee->user->status" size="sm" /></p>
                @else
                    <form method="POST" action="{{ route('employees.provision-portal', $employee) }}" class="mt-3 grid grid-cols-1 gap-3 sm:grid-cols-3">
                        @csrf
                        <input type="email" name="email" placeholder="employee@store.local" required>
                        <input type="password" name="password" placeholder="Initial password (min 8)" minlength="8" required>
                        <button type="submit" class="rounded-xl border border-teal-700 px-4 py-2 text-sm font-semibold text-teal-800 hover:bg-teal-50">Provision Portal Login</button>
                    </form>
                @endif
            </div>
        </section>
    </div>

    {{-- Attendance & Payroll History --}}
    <div class="no-print grid grid-cols-1 gap-6 lg:grid-cols-2">
        <section class="rounded-xl border border-gray-200 bg-white overflow-hidden">
            <div class="px-5 py-4 border-b border-gray-100"><h3 class="text-sm font-semibold text-slate-900">Recent DTR Logs</h3></div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-100 text-xs">
                    <thead class="bg-slate-50 text-slate-600">
                        <tr><th class="px-3 py-2 text-left">Date</th><th class="px-3 py-2 text-left">In / Out</th><th class="px-3 py-2 text-center">Reg / OT</th><th class="px-3 py-2 text-center">Status</th></tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse ($recentLogs as $log)
                            <tr>
                                <td class="px-3 py-2 whitespace-nowrap">{{ $log->log_date->format('M j, Y') }}</td>
                                <td class="px-3 py-2 whitespace-nowrap">{{ $log->time_in?->format('h:i A') }} – {{ $log->time_out?->format('h:i A') ?? '—' }}</td>
                                <td class="px-3 py-2 text-center tabular-nums">{{ number_format((float)$log->regular_hrs, 2) }}h / {{ number_format((float)$log->ot_hrs, 2) }}h</td>
                                <td class="px-3 py-2 text-center"><x-badge :status="$log->statusLabel()" size="sm" /></td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="px-3 py-6 text-center text-gray-500">No attendance logs yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        <section class="rounded-xl border border-gray-200 bg-white overflow-hidden">
            <div class="px-5 py-4 border-b border-gray-100"><h3 class="text-sm font-semibold text-slate-900">Payroll History</h3></div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-100 text-xs">
                    <thead class="bg-slate-50 text-slate-600">
                        <tr><th class="px-3 py-2 text-left">Period</th><th class="px-3 py-2 text-right">Gross</th><th class="px-3 py-2 text-right">Net Pay</th><th class="px-3 py-2 text-right">Payslip</th></tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse ($payrollRecords as $pr)
                            <tr>
                                <td class="px-3 py-2">{{ $pr->payrollPeriod->label() }}</td>
                                <td class="px-3 py-2 text-right tabular-nums">₱{{ number_format((float)$pr->gross_pay, 2) }}</td>
                                <td class="px-3 py-2 text-right font-semibold tabular-nums text-teal-800">₱{{ number_format((float)$pr->net_pay, 2) }}</td>
                                <td class="px-3 py-2 text-right whitespace-nowrap space-x-2">
                                    <a href="{{ route('payroll.payslip', $pr) }}" class="text-teal-700 font-semibold hover:underline">View</a>
                                    <a href="{{ route('payroll.payslip.pdf', $pr) }}" class="text-slate-700 font-semibold hover:underline">PDF</a>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="px-3 py-6 text-center text-gray-500">No payroll records yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>
</div>
@endsection
