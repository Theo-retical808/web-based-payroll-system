<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#0b1f33">
    <title>Sign in · PayTrack PH</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-50 text-slate-900 antialiased">
    <main class="grid min-h-screen lg:grid-cols-[1.05fr_.95fr]">
        <section class="relative hidden overflow-hidden bg-[#0b1f33] p-12 text-white lg:flex lg:flex-col lg:justify-between xl:p-16">
            <a href="{{ route('splash') }}" class="flex items-center gap-3">
                <span class="grid h-11 w-11 place-items-center rounded-2xl bg-teal-500 text-[#0b1f33]">
                    <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M4 20V6.5A2.5 2.5 0 0 1 6.5 4h11A2.5 2.5 0 0 1 20 6.5V20M2 20h20M8 8h2m4 0h2m-8 4h2m4 0h2m-8 4h2m4 0h2M11 20v-3h2v3" stroke-linecap="round" stroke-linejoin="round"/></svg>
                </span>
                <span class="text-lg font-bold">PayTrack PH</span>
            </a>

            <div class="relative z-10 max-w-xl">
                <span class="text-sm font-semibold uppercase tracking-[.18em] text-teal-300">Role-Based Access</span>
                <h1 class="mt-5 text-4xl font-bold leading-tight xl:text-5xl">Multi-tenant payroll built with privacy by design.</h1>
                <p class="mt-5 text-base leading-7 text-slate-300">Sign in with your assigned Admin, Store Client, or Employee account. Each tier routes strictly to its authorized workspace.</p>
                <div class="mt-8 grid gap-3 sm:grid-cols-3">
                    <div class="rounded-2xl border border-white/15 bg-white/5 p-4"><p class="text-xs font-semibold text-teal-200">Admin</p><p class="mt-1 text-sm font-medium">Tenant Control</p></div>
                    <div class="rounded-2xl border border-white/15 bg-white/5 p-4"><p class="text-xs font-semibold text-teal-200">Client</p><p class="mt-1 text-sm font-medium">DTR & Payroll</p></div>
                    <div class="rounded-2xl border border-white/15 bg-white/5 p-4"><p class="text-xs font-semibold text-teal-200">Employee</p><p class="mt-1 text-sm font-medium">QR & Payslips</p></div>
                </div>
            </div>

            <p class="text-sm text-slate-400">Compliant with RA 10173 (Data Privacy Act of 2012)</p>
            <div class="pointer-events-none absolute -bottom-28 -right-20 h-80 w-80 rounded-full border-[48px] border-teal-500/10"></div>
        </section>

        <section class="flex items-center justify-center px-5 py-10 sm:px-10">
            <div class="w-full max-w-md">
                <div class="mb-7">
                    <h2 class="text-3xl font-bold tracking-tight text-[#0b1f33]">Sign in</h2>
                    <p class="mt-2 text-sm text-slate-600">Enter your email and password to access your portal.</p>
                </div>

                @if ($errors->any())
                    <div role="alert" class="mb-5 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm font-medium text-rose-900">
                        {{ $errors->first() }}
                    </div>
                @endif

                <form method="POST" action="{{ route('login.submit') }}" class="space-y-4">
                    @csrf
                    <div>
                        <label for="email" class="mb-1.5 block text-sm font-semibold text-slate-800">Email Address</label>
                        <input id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="email" required autofocus placeholder="you@store.local" class="w-full">
                    </div>
                    <div>
                        <label for="password" class="mb-1.5 block text-sm font-semibold text-slate-800">Password</label>
                        <input id="password" name="password" type="password" autocomplete="current-password" required placeholder="••••••••" class="w-full">
                    </div>
                    <div class="flex items-center justify-between text-sm">
                        <label class="inline-flex items-center gap-2 text-slate-600">
                            <input type="checkbox" name="remember" class="rounded border-slate-300 text-teal-700 focus:ring-teal-500">
                            Keep me signed in
                        </label>
                    </div>
                    <button type="submit" class="flex min-h-11 w-full items-center justify-center gap-2 rounded-xl bg-teal-700 px-5 py-3 text-sm font-semibold text-white shadow-sm transition hover:bg-teal-800">
                        Sign in <span aria-hidden="true">→</span>
                    </button>
                </form>

                <div class="mt-6 rounded-xl border border-slate-200 bg-white p-4 text-xs text-slate-700 space-y-2">
                    <p class="font-semibold text-[#0b1f33]">Seeded Accounts (password: <code class="rounded bg-slate-100 px-1.5 py-0.5 font-semibold">password</code>)</p>
                    <div class="grid grid-cols-1 gap-1.5 font-mono text-[11px]">
                        <div class="flex justify-between"><span>System Admin:</span><span>admin@payroll.local</span></div>
                        <div class="flex justify-between"><span>Palma Owner (Store 1):</span><span>owner@palma.local</span></div>
                        <div class="flex justify-between"><span>Rizal Owner (Store 2):</span><span>owner@rizal.local</span></div>
                        <div class="flex justify-between"><span>Employee Portal (EMP-0001):</span><span>maria@palma.local</span></div>
                    </div>
                </div>
            </div>
        </section>
    </main>
</body>
</html>
