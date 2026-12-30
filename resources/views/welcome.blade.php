<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#0b1f33">
    <title>PayTrack PH · Multi-Tenant Employee, Attendance & Payroll Platform</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-white text-slate-900 antialiased">
    <header class="mx-auto flex max-w-7xl items-center justify-between px-5 py-5 lg:px-8">
        <a href="{{ route('splash') }}" class="flex items-center gap-3">
            <span class="grid h-11 w-11 place-items-center rounded-2xl bg-[#0b1f33] text-white">
                <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M4 20V6.5A2.5 2.5 0 0 1 6.5 4h11A2.5 2.5 0 0 1 20 6.5V20M2 20h20M8 8h2m4 0h2m-8 4h2m4 0h2m-8 4h2m4 0h2M11 20v-3h2v3" stroke-linecap="round" stroke-linejoin="round"/></svg>
            </span>
            <span>
                <span class="block text-base font-bold text-[#0b1f33]">PayTrack PH</span>
                <span class="block text-xs text-slate-600">Records · Camera QR · Payroll</span>
            </span>
        </a>
        <div class="flex items-center gap-3">
            <a href="{{ route('kiosk.show', 'PGS-001') }}" class="hidden sm:inline-flex rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-[#0b1f33] transition hover:border-teal-600 hover:bg-teal-50">Open QR Kiosk</a>
            <a href="{{ route('login') }}" class="rounded-xl bg-[#0b1f33] px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-[#163653]">Sign in</a>
        </div>
    </header>

    <main class="mx-auto grid max-w-7xl items-center gap-12 px-5 pb-16 pt-10 lg:grid-cols-[1.05fr_.95fr] lg:px-8 lg:pb-24 lg:pt-14">
        <section class="max-w-2xl">
            <span class="inline-flex items-center gap-2 rounded-full border border-teal-200 bg-teal-50 px-3.5 py-1.5 text-xs font-semibold text-teal-900">
                <span class="h-2 w-2 rounded-full bg-teal-600"></span>RA 10173 Privacy-Separated Multi-Tenant Platform
            </span>
            <h1 class="mt-6 text-4xl font-bold leading-tight tracking-tight text-[#0b1f33] sm:text-5xl lg:text-6xl">
                Employee records, QR timekeeping & automated payroll.
            </h1>
            <p class="mt-5 max-w-xl text-lg leading-8 text-slate-600">
                Built for Philippine micro and small enterprises with strict tenant isolation, camera QR kiosks with 10-second cooldown, automated DTR calculations, statutory deductions, and Dompdf payslips.
            </p>
            <div class="mt-8 flex flex-wrap gap-3">
                <a href="{{ route('login') }}" class="inline-flex items-center gap-2 rounded-xl bg-teal-700 px-6 py-3.5 text-sm font-semibold text-white shadow-sm transition hover:bg-teal-800">
                    Launch Workspace <span aria-hidden="true">→</span>
                </a>
                <a href="{{ route('kiosk.show', 'PGS-001') }}" class="rounded-xl border border-slate-300 bg-white px-6 py-3.5 text-sm font-semibold text-[#0b1f33] transition hover:border-teal-600 hover:bg-teal-50">
                    Demo Camera QR Kiosk
                </a>
            </div>
        </section>

        <section class="relative">
            <div class="absolute -inset-4 rounded-[2rem] bg-teal-50 sm:-inset-6"></div>
            <div class="relative overflow-hidden rounded-[1.75rem] border border-slate-200 bg-white shadow-2xl shadow-[#0b1f33]/10">
                <div class="flex items-center justify-between border-b border-slate-200 bg-[#0b1f33] px-5 py-4 text-white">
                    <div>
                        <p class="text-sm font-semibold">Two-Tier Architecture</p>
                        <p class="text-xs text-slate-300">Strict Role & Tenant Separation</p>
                    </div>
                    <span class="rounded-full bg-teal-500/20 px-3 py-1 text-xs font-semibold text-teal-100">10-Table Schema</span>
                </div>
                <div class="divide-y divide-slate-100 p-5 space-y-4">
                    <div class="pb-3">
                        <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Tier 1 · System Administrator</p>
                        <p class="mt-1 text-sm text-slate-700">Registers store tenants, provisions client accounts, monitors global audit logs. Blocked from wage rates, 201 records, and payroll data.</p>
                    </div>
                    <div class="py-3">
                        <p class="text-xs font-semibold uppercase tracking-wider text-teal-700">Tier 2 · Client (Store Owner / Manager)</p>
                        <p class="mt-1 text-sm text-slate-700">Full control inside assigned <code class="rounded bg-slate-100 px-1.5 py-0.5 text-xs">store_id</code>: wage schemes, shifts, QR badges, DTR verification, cash advance, payroll lock & PDF payslips.</p>
                    </div>
                    <div class="pt-3">
                        <p class="text-xs font-semibold uppercase tracking-wider text-sky-700">Tier 3 · Employee Self-Service</p>
                        <p class="mt-1 text-sm text-slate-700">Personal encrypted QR badge for camera kiosk Time In/Out, attendance history, and finalized PDF payslip downloads.</p>
                    </div>
                </div>
            </div>
        </section>
    </main>
</body>
</html>
