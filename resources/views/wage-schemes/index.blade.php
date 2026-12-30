@extends('layouts.app')
@section('title', 'Wage Schemes')
@section('page-title', 'Wage Schemes & Statutory Rules')

@section('content')
<div class="space-y-6" x-data="{ showCreate: false, editScheme: null }">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <p class="text-sm text-slate-600">Configure store-specific hourly, daily, or monthly compensation templates, OT multipliers, grace periods, and statutory deduction toggles.</p>
        <button @click="showCreate = true" class="shrink-0 rounded-xl bg-teal-700 px-4 py-2.5 text-sm font-semibold text-white hover:bg-teal-800">+ New Wage Scheme</button>
    </div>

    <div class="grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-3">
        @forelse ($schemes as $scheme)
            <div class="rounded-xl border border-gray-200 bg-white p-5 flex flex-col justify-between gap-4">
                <div>
                    <div class="flex items-start justify-between gap-2">
                        <h3 class="text-base font-bold text-slate-900">{{ $scheme->scheme_name }}</h3>
                        <x-badge :status="$scheme->pay_basis" size="sm" />
                    </div>
                    <p class="mt-2 text-2xl font-bold text-teal-800">
                        ₱{{ number_format((float) $scheme->base_rate, 2) }}
                        <span class="text-xs font-normal text-slate-500">/ {{ $scheme->pay_basis === 'monthly' ? 'month' : ($scheme->pay_basis === 'daily' ? 'day' : 'hour') }}</span>
                    </p>
                    <dl class="mt-4 grid grid-cols-2 gap-2 text-xs text-slate-600 border-t border-slate-100 pt-3">
                        <div><dt class="text-slate-400">OT Multiplier</dt><dd class="font-semibold text-slate-800">{{ number_format((float) $scheme->ot_multiplier, 2) }}×</dd></div>
                        <div><dt class="text-slate-400">Grace Period</dt><dd class="font-semibold text-slate-800">{{ $scheme->grace_mins }} mins</dd></div>
                        <div class="col-span-2 pt-1">
                            <dt class="text-slate-400 mb-1">Statutory Deductions</dt>
                            <dd class="flex flex-wrap gap-1.5">
                                <span class="rounded-md px-2 py-0.5 font-semibold {{ $scheme->hasStatutoryFlag('sss') ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-100 text-slate-400 line-through' }}">SSS</span>
                                <span class="rounded-md px-2 py-0.5 font-semibold {{ $scheme->hasStatutoryFlag('philhealth') ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-100 text-slate-400 line-through' }}">PhilHealth</span>
                                <span class="rounded-md px-2 py-0.5 font-semibold {{ $scheme->hasStatutoryFlag('pagibig') ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-100 text-slate-400 line-through' }}">Pag-IBIG</span>
                            </dd>
                        </div>
                    </dl>
                </div>
                <div class="flex items-center justify-between border-t border-slate-100 pt-3 text-xs">
                    <span class="text-slate-500">{{ $scheme->employees_count }} assigned employee(s)</span>
                    <div class="flex gap-2">
                        <button @click="editScheme = @js([
                            'id' => $scheme->id,
                            'scheme_name' => $scheme->scheme_name,
                            'pay_basis' => $scheme->pay_basis,
                            'base_rate' => (float) $scheme->base_rate,
                            'ot_multiplier' => (float) $scheme->ot_multiplier,
                            'grace_mins' => $scheme->grace_mins,
                            'sss' => $scheme->hasStatutoryFlag('sss'),
                            'philhealth' => $scheme->hasStatutoryFlag('philhealth'),
                            'pagibig' => $scheme->hasStatutoryFlag('pagibig'),
                        ])" class="rounded-lg border border-slate-300 px-3 py-1 font-semibold text-slate-700 hover:bg-slate-100">Edit</button>
                        @if ($scheme->employees_count === 0)
                            <form method="POST" action="{{ route('wage-schemes.destroy', $scheme) }}" onsubmit="return confirm('Delete this wage scheme?')">
                                @csrf @method('DELETE')
                                <button type="submit" class="rounded-lg border border-rose-300 px-3 py-1 font-semibold text-rose-700 hover:bg-rose-50">Delete</button>
                            </form>
                        @endif
                    </div>
                </div>
            </div>
        @empty
            <div class="col-span-full rounded-xl border border-dashed border-slate-300 bg-white p-10 text-center text-sm text-slate-500">
                No wage schemes configured yet. Create your first compensation template to link employees.
            </div>
        @endforelse
    </div>

    {{-- Create Modal --}}
    <div x-show="showCreate" style="display:none" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4" @click.self="showCreate = false">
        <div class="w-full max-w-lg rounded-2xl bg-white p-6 shadow-xl">
            <h3 class="text-lg font-bold text-slate-900">Create Wage Scheme</h3>
            <form method="POST" action="{{ route('wage-schemes.store') }}" class="mt-4 space-y-3">
                @csrf
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Scheme Name</label>
                    <input type="text" name="scheme_name" required placeholder="e.g. Daily Regular Staff" class="w-full">
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Pay Basis</label>
                        <select name="pay_basis" class="w-full">
                            <option value="hourly">Hourly</option>
                            <option value="daily" selected>Daily</option>
                            <option value="monthly">Monthly</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Base Rate (₱)</label>
                        <input type="number" step="0.01" min="0.01" name="base_rate" required class="w-full">
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">OT Multiplier</label>
                        <input type="number" step="0.01" min="1" max="5" name="ot_multiplier" value="1.25" required class="w-full">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Grace Period (mins)</label>
                        <input type="number" min="0" max="120" name="grace_mins" value="10" required class="w-full">
                    </div>
                </div>
                <div class="pt-1">
                    <p class="text-xs font-semibold text-slate-700 mb-2">Statutory Deduction Toggles</p>
                    <div class="flex flex-wrap gap-4 text-sm">
                        <label class="inline-flex items-center gap-2"><input type="checkbox" name="sss" value="1" checked class="rounded border-slate-300 text-teal-700"> SSS</label>
                        <label class="inline-flex items-center gap-2"><input type="checkbox" name="philhealth" value="1" checked class="rounded border-slate-300 text-teal-700"> PhilHealth</label>
                        <label class="inline-flex items-center gap-2"><input type="checkbox" name="pagibig" value="1" checked class="rounded border-slate-300 text-teal-700"> Pag-IBIG</label>
                    </div>
                </div>
                <div class="flex justify-end gap-2 pt-3">
                    <button type="button" @click="showCreate = false" class="rounded-xl border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-700">Cancel</button>
                    <button type="submit" class="rounded-xl bg-teal-700 px-4 py-2 text-sm font-semibold text-white hover:bg-teal-800">Save Scheme</button>
                </div>
            </form>
        </div>
    </div>

    {{-- Edit Modal --}}
    <div x-show="editScheme" style="display:none" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4" @click.self="editScheme = null">
        <template x-if="editScheme">
            <div class="w-full max-w-lg rounded-2xl bg-white p-6 shadow-xl">
                <h3 class="text-lg font-bold text-slate-900">Edit Wage Scheme</h3>
                <form method="POST" :action="`{{ url('/wage-schemes') }}/${editScheme.id}`" class="mt-4 space-y-3">
                    @csrf @method('PUT')
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Scheme Name</label>
                        <input type="text" name="scheme_name" required x-model="editScheme.scheme_name" class="w-full">
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Pay Basis</label>
                            <select name="pay_basis" x-model="editScheme.pay_basis" class="w-full">
                                <option value="hourly">Hourly</option>
                                <option value="daily">Daily</option>
                                <option value="monthly">Monthly</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Base Rate (₱)</label>
                            <input type="number" step="0.01" min="0.01" name="base_rate" required x-model="editScheme.base_rate" class="w-full">
                        </div>
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">OT Multiplier</label>
                            <input type="number" step="0.01" min="1" max="5" name="ot_multiplier" required x-model="editScheme.ot_multiplier" class="w-full">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Grace Period (mins)</label>
                            <input type="number" min="0" max="120" name="grace_mins" required x-model="editScheme.grace_mins" class="w-full">
                        </div>
                    </div>
                    <div class="pt-1">
                        <p class="text-xs font-semibold text-slate-700 mb-2">Statutory Deduction Toggles</p>
                        <div class="flex flex-wrap gap-4 text-sm">
                            <label class="inline-flex items-center gap-2"><input type="checkbox" name="sss" value="1" x-model="editScheme.sss" class="rounded border-slate-300 text-teal-700"> SSS</label>
                            <label class="inline-flex items-center gap-2"><input type="checkbox" name="philhealth" value="1" x-model="editScheme.philhealth" class="rounded border-slate-300 text-teal-700"> PhilHealth</label>
                            <label class="inline-flex items-center gap-2"><input type="checkbox" name="pagibig" value="1" x-model="editScheme.pagibig" class="rounded border-slate-300 text-teal-700"> Pag-IBIG</label>
                        </div>
                    </div>
                    <div class="flex justify-end gap-2 pt-3">
                        <button type="button" @click="editScheme = null" class="rounded-xl border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-700">Cancel</button>
                        <button type="submit" class="rounded-xl bg-teal-700 px-4 py-2 text-sm font-semibold text-white hover:bg-teal-800">Update Scheme</button>
                    </div>
                </form>
            </div>
        </template>
    </div>
</div>
@endsection
