<div class="space-y-4">
    @if ($feedback)
        <div class="rounded-xl border px-4 py-3 text-sm font-medium {{ $feedbackType === 'success' ? 'border-emerald-200 bg-emerald-50 text-emerald-900' : 'border-rose-200 bg-rose-50 text-rose-900' }}">
            {{ $feedback }}
        </div>
    @endif

    <div class="rounded-xl border border-gray-200 bg-white p-4 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div class="flex flex-wrap gap-6 text-sm">
            <div><span class="text-xs text-slate-500 block">Gross Payroll</span><strong class="tabular-nums text-slate-900">₱{{ number_format($totals['gross'], 2) }}</strong></div>
            <div><span class="text-xs text-slate-500 block">SSS + PhilHealth + Pag-IBIG</span><strong class="tabular-nums text-slate-900">₱{{ number_format($totals['sss'] + $totals['philhealth'] + $totals['pagibig'], 2) }}</strong></div>
            <div><span class="text-xs text-slate-500 block">Cash Advances (Vale)</span><strong class="tabular-nums text-amber-700">₱{{ number_format($totals['advance'], 2) }}</strong></div>
            <div><span class="text-xs text-slate-500 block">Total Net Pay</span><strong class="tabular-nums text-teal-800 text-base">₱{{ number_format($totals['net'], 2) }}</strong></div>
        </div>

        @if (! $period->isLocked())
            <div class="flex flex-wrap gap-2">
                <button wire:click="generatePayroll" wire:loading.attr="disabled" class="rounded-xl bg-teal-700 px-4 py-2 text-xs font-semibold text-white hover:bg-teal-800 disabled:opacity-50">
                    {{ $records->isEmpty() ? 'Generate Payroll' : 'Recalculate Draft' }}
                </button>
                @if ($records->isNotEmpty())
                    <button wire:click="lockPeriod" wire:confirm="Lock this payroll period? Once locked, all records become permanently read-only and immutable (BR-04)." class="rounded-xl bg-[#0b1f33] px-4 py-2 text-xs font-semibold text-white hover:bg-[#163653]">
                        Lock & Finalize Cutoff
                    </button>
                @endif
            </div>
        @else
            <span class="inline-flex items-center gap-1.5 rounded-lg bg-emerald-50 border border-emerald-200 px-3 py-1.5 text-xs font-semibold text-emerald-800">
                🔒 Locked & Immutable (BR-04)
            </span>
        @endif
    </div>

    <div class="rounded-xl border border-gray-200 bg-white overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-200 text-xs">
            <thead class="bg-slate-50 uppercase text-slate-600">
                <tr>
                    <th class="px-3 py-3 text-left font-semibold">Employee</th>
                    <th class="px-3 py-3 text-right font-semibold">Reg Hrs</th>
                    <th class="px-3 py-3 text-right font-semibold">OT Hrs</th>
                    <th class="px-3 py-3 text-right font-semibold">Late / UT</th>
                    <th class="px-3 py-3 text-right font-semibold">Gross Pay</th>
                    <th class="px-3 py-3 text-right font-semibold">SSS</th>
                    <th class="px-3 py-3 text-right font-semibold">PH</th>
                    <th class="px-3 py-3 text-right font-semibold">Pag-IBIG</th>
                    <th class="px-3 py-3 text-right font-semibold">Cash Adv (Vale)</th>
                    <th class="px-3 py-3 text-right font-semibold">Net Pay</th>
                    <th class="px-3 py-3 text-right font-semibold">Payslip</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @forelse ($records as $r)
                    <tr class="hover:bg-slate-50">
                        <td class="px-3 py-2.5 whitespace-nowrap">
                            <p class="font-semibold text-slate-900">{{ $r->employee?->full_name }}</p>
                            <p class="font-mono text-[11px] text-slate-500">{{ $r->employee?->employee_code }} · {{ $r->employee?->wageScheme?->pay_basis }}</p>
                        </td>
                        <td class="px-3 py-2.5 text-right tabular-nums">{{ number_format((float)$r->regular_hrs, 2) }}</td>
                        <td class="px-3 py-2.5 text-right tabular-nums">{{ number_format((float)$r->ot_hrs, 2) }}</td>
                        <td class="px-3 py-2.5 text-right tabular-nums text-slate-600">{{ $r->late_mins }}m / {{ $r->undertime_mins }}m</td>
                        <td class="px-3 py-2.5 text-right font-semibold tabular-nums">₱{{ number_format((float)$r->gross_pay, 2) }}</td>
                        <td class="px-3 py-2.5 text-right tabular-nums">₱{{ number_format((float)$r->sss_ded, 2) }}</td>
                        <td class="px-3 py-2.5 text-right tabular-nums">₱{{ number_format((float)$r->philhealth_ded, 2) }}</td>
                        <td class="px-3 py-2.5 text-right tabular-nums">₱{{ number_format((float)$r->pagibig_ded, 2) }}</td>
                        <td class="px-3 py-2.5 text-right whitespace-nowrap">
                            @if (! $period->isLocked())
                                <div class="inline-flex items-center gap-1">
                                    <input type="number" step="0.01" min="0" wire:model="cashAdvances.{{ $r->id }}" class="w-24 rounded-lg border border-slate-300 px-2 py-1 text-right text-xs tabular-nums">
                                    <button wire:click="saveAdvance({{ $r->id }})" class="rounded-lg bg-slate-800 px-2 py-1 text-[11px] font-semibold text-white hover:bg-slate-700">Save</button>
                                </div>
                            @else
                                <span class="tabular-nums text-amber-800">₱{{ number_format((float)$r->cash_advance, 2) }}</span>
                            @endif
                        </td>
                        <td class="px-3 py-2.5 text-right font-bold text-teal-800 tabular-nums">₱{{ number_format((float)$r->net_pay, 2) }}</td>
                        <td class="px-3 py-2.5 text-right whitespace-nowrap space-x-2">
                            <a href="{{ route('payroll.payslip', $r) }}" class="text-teal-700 font-semibold hover:underline">View</a>
                            <a href="{{ route('payroll.payslip.pdf', $r) }}" class="text-slate-700 font-semibold hover:underline">PDF</a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="11" class="px-4 py-10 text-center text-gray-500">No payroll records generated yet. Click <strong>Generate Payroll</strong> to compute from verified DTR logs.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
