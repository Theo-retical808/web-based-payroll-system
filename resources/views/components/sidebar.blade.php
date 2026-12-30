@props(['activeRoute' => ''])

@php
    $user = auth()->user();
    $activeStore = $user?->activeStore();
    $linkClass = fn (string $prefix) => str_starts_with($activeRoute, $prefix)
        ? 'flex items-center gap-3 px-3 py-2 rounded-lg text-sm font-medium bg-teal-700 text-white shadow-sm w-full'
        : 'flex items-center gap-3 px-3 py-2 rounded-lg text-sm font-medium text-slate-200 hover:bg-white/10 hover:text-white transition-colors w-full';
@endphp

<div class="flex flex-col h-full">
    {{-- Brand --}}
    <div class="flex items-center gap-3 px-4 py-5 border-b border-white/10">
        <div class="w-9 h-9 bg-teal-600 rounded-xl flex items-center justify-center shrink-0">
            <svg class="w-5 h-5 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>
            </svg>
        </div>
        <div class="min-w-0">
            @if ($user?->isAdmin())
                <p class="text-sm font-bold text-white leading-tight truncate">PayTrack Platform</p>
                <p class="text-xs text-teal-300 truncate">System Administration</p>
            @elseif ($user?->isEmployee())
                <p class="text-sm font-bold text-white leading-tight truncate">{{ $activeStore?->store_name ?? 'Employee Portal' }}</p>
                <p class="text-xs text-teal-300 truncate">Self-Service Portal</p>
            @else
                <p class="text-sm font-bold text-white leading-tight truncate">{{ $activeStore?->store_name ?? 'Store Workspace' }}</p>
                <p class="text-xs text-teal-300 truncate">{{ $activeStore?->store_code ?? 'Client Portal' }}</p>
            @endif
        </div>
    </div>

    <nav class="flex-1 overflow-y-auto px-3 py-4 space-y-6">
        @if ($user?->isAdmin())
            {{-- SYSTEM ADMINISTRATOR (RA 10173 Privacy Boundary Enforced) --}}
            <div>
                <p class="px-3 mb-1.5 text-xs font-semibold text-slate-400 uppercase tracking-wider">Platform Control</p>
                <div class="space-y-0.5">
                    <a href="{{ route('admin.dashboard') }}" class="{{ $linkClass('admin.dashboard') }}">
                        <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/></svg>
                        Platform Overview
                    </a>
                    <a href="{{ route('admin.stores.index') }}" class="{{ $linkClass('admin.stores') }}">
                        <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5"/></svg>
                        Store Tenants
                    </a>
                    <a href="{{ route('admin.users.index') }}" class="{{ $linkClass('admin.users') }}">
                        <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"/></svg>
                        Client Accounts
                    </a>
                    <a href="{{ route('admin.audit.index') }}" class="{{ $linkClass('admin.audit') }}">
                        <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg>
                        Global Audit Logs
                    </a>
                </div>
            </div>

            <div class="mx-2 rounded-xl border border-amber-400/20 bg-amber-400/10 p-3 text-xs text-amber-100 leading-relaxed">
                <p class="font-semibold text-amber-200">RA 10173 Privacy Wall</p>
                <p class="mt-1 text-amber-100/80">Store wage rates, employee 201 data, and payroll records are strictly blocked at middleware and query level.</p>
            </div>
        @elseif ($user?->isEmployee())
            {{-- EMPLOYEE SELF-SERVICE --}}
            <div>
                <p class="px-3 mb-1.5 text-xs font-semibold text-slate-400 uppercase tracking-wider">My Workspace</p>
                <div class="space-y-0.5">
                    <a href="{{ route('portal.dashboard') }}" class="{{ $linkClass('portal.dashboard') }}">
                        <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/></svg>
                        My Badge & Overview
                    </a>
                    <a href="{{ route('portal.attendance') }}" class="{{ $linkClass('portal.attendance') }}">
                        <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        Attendance History
                    </a>
                    <a href="{{ route('portal.payslips') }}" class="{{ $linkClass('portal.payslips') }}">
                        <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                        My Payslips
                    </a>
                </div>
            </div>
        @else
            {{-- CLIENT (STORE OWNER / MANAGER) --}}
            <div>
                <a href="{{ route('dashboard.index') }}" class="{{ $linkClass('dashboard') }}">
                    <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/></svg>
                    Dashboard
                </a>
            </div>

            <div>
                <p class="px-3 mb-1.5 text-xs font-semibold text-slate-400 uppercase tracking-wider">People & Rules</p>
                <div class="space-y-0.5">
                    <a href="{{ route('employees.index') }}" class="{{ $linkClass('employees') }}">
                        <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                        Employees (201)
                    </a>
                    <a href="{{ route('wage-schemes.index') }}" class="{{ $linkClass('wage-schemes') }}">
                        <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        Wage Schemes
                    </a>
                    <a href="{{ route('work-schedules.index') }}" class="{{ $linkClass('work-schedules') }}">
                        <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        Work Schedules
                    </a>
                </div>
            </div>

            <div>
                <p class="px-3 mb-1.5 text-xs font-semibold text-slate-400 uppercase tracking-wider">Timekeeping</p>
                <div class="space-y-0.5">
                    <a href="{{ route('attendance.overview') }}" class="{{ $linkClass('attendance.overview') }}">
                        <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/></svg>
                        Overview
                    </a>
                    <a href="{{ route('attendance.records') }}" class="{{ $linkClass('attendance.records') }}">
                        <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2"/></svg>
                        DTR Logs
                    </a>
                    <a href="{{ route('attendance.adjustments') }}" class="{{ $linkClass('attendance.adjustments') }}">
                        <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/></svg>
                        Exceptions & OT
                    </a>
                    @if ($activeStore)
                        <a href="{{ route('kiosk.show', $activeStore->store_code) }}" target="_blank" class="flex items-center gap-3 px-3 py-2 rounded-lg text-sm font-medium text-teal-200 hover:bg-white/10 hover:text-white transition-colors w-full">
                            <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v1m6 11h2m-6 0h-2v4m0-11v3m0 0h.01M12 12h4.01M16 20h4M4 12h4m12 0h.01M5 8h2a1 1 0 001-1V5a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1zm12 0h2a1 1 0 001-1V5a1 1 0 00-1-1h-2a1 1 0 00-1 1v2a1 1 0 001 1zM5 20h2a1 1 0 001-1v-2a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1z"/></svg>
                            Launch QR Kiosk ↗
                        </a>
                    @endif
                </div>
            </div>

            <div>
                <p class="px-3 mb-1.5 text-xs font-semibold text-slate-400 uppercase tracking-wider">Payroll & Audit</p>
                <div class="space-y-0.5">
                    <a href="{{ route('payroll.overview') }}" class="{{ $linkClass('payroll.overview') }}">
                        <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
                        Overview
                    </a>
                    <a href="{{ route('payroll.periods') }}" class="{{ str_starts_with($activeRoute, 'payroll.periods') || str_starts_with($activeRoute, 'payroll.records') || str_starts_with($activeRoute, 'payroll.payslip') ? $linkClass('payroll.') : $linkClass('payroll.periods') }}">
                        <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                        Payroll Periods
                    </a>
                    <a href="{{ route('audit.index') }}" class="{{ $linkClass('audit') }}">
                        <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2m-3 7h3m-3 4h3"/></svg>
                        Store Audit Log
                    </a>
                </div>
            </div>
        @endif
    </nav>
</div>
