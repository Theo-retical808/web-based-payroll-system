@extends('layouts.app')
@section('title', 'Employees (201)')
@section('page-title', 'Employee 201 Records')

@section('content')
<div class="space-y-6" x-data="{ showCreate: false, createPortal: false }">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <p class="text-sm text-slate-600">Manage digital 201 records, wage scheme links, shift assignments, and encrypted QR attendance badges.</p>
        <button @click="showCreate = true" class="shrink-0 rounded-xl bg-teal-700 px-4 py-2.5 text-sm font-semibold text-white hover:bg-teal-800">+ Add Employee</button>
    </div>

    <livewire:employee-directory />

    {{-- Add Employee Modal --}}
    <div x-show="showCreate" style="display:none" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4 overflow-y-auto" @click.self="showCreate = false">
        <div class="w-full max-w-2xl rounded-2xl bg-white p-6 shadow-xl my-8">
            <h3 class="text-lg font-bold text-slate-900">Add Employee 201 Record</h3>
            <p class="text-xs text-slate-500 mt-0.5">A unique SHA-256 hashed encrypted QR badge is generated automatically.</p>
            <form method="POST" action="{{ route('employees.store') }}" class="mt-4 space-y-4">
                @csrf
                <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Employee Code</label>
                        <input type="text" name="employee_code" required placeholder="EMP-0016" class="w-full uppercase">
                    </div>
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Full Name</label>
                        <input type="text" name="full_name" required class="w-full">
                    </div>
                </div>
                <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Position</label>
                        <input type="text" name="position" required placeholder="Cashier / Clerk" class="w-full">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Wage Scheme</label>
                        <select name="wage_scheme_id" required class="w-full">
                            @foreach ($wageSchemes as $ws)
                                <option value="{{ $ws->id }}">{{ $ws->scheme_name }} (₱{{ number_format((float)$ws->base_rate, 2) }}/{{ $ws->pay_basis }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Work Schedule</label>
                        <select name="schedule_id" required class="w-full">
                            @foreach ($schedules as $sc)
                                <option value="{{ $sc->id }}">{{ $sc->shift_name }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                    <div><label class="block text-xs font-semibold text-slate-700 mb-1">SSS No.</label><input type="text" name="sss_no" placeholder="34-xxxxxxx-x" class="w-full"></div>
                    <div><label class="block text-xs font-semibold text-slate-700 mb-1">PhilHealth No.</label><input type="text" name="philhealth_no" placeholder="12-xxxxxxxxx-x" class="w-full"></div>
                    <div><label class="block text-xs font-semibold text-slate-700 mb-1">Pag-IBIG No.</label><input type="text" name="pagibig_no" placeholder="1210-xxxx-xxxx" class="w-full"></div>
                </div>
                <div class="rounded-xl border border-slate-200 bg-slate-50 p-3.5">
                    <label class="inline-flex items-center gap-2 text-sm font-medium text-slate-800">
                        <input type="checkbox" name="create_portal_login" value="1" x-model="createPortal" class="rounded border-slate-300 text-teal-700">
                        Provision employee self-service portal login
                    </label>
                    <div x-show="createPortal" class="mt-3 grid grid-cols-1 gap-3 sm:grid-cols-2">
                        <div><label class="block text-xs font-semibold text-slate-700 mb-1">Portal Email</label><input type="email" name="portal_email" class="w-full"></div>
                        <div><label class="block text-xs font-semibold text-slate-700 mb-1">Initial Password</label><input type="password" name="portal_password" minlength="8" class="w-full"></div>
                    </div>
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="showCreate = false" class="rounded-xl border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-700">Cancel</button>
                    <button type="submit" class="rounded-xl bg-teal-700 px-4 py-2 text-sm font-semibold text-white hover:bg-teal-800">Save & Generate QR</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
