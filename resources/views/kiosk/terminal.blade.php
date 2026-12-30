@extends('layouts.terminal')
@section('title', 'QR Attendance Kiosk — '.$store->store_name)

@section('content')
<div
    x-data="qrKiosk('{{ $store->store_code }}', '{{ route('kiosk.scan', $store->store_code) }}', '{{ csrf_token() }}', @js($recentLogs->map(fn($l) => [
        'name' => $l->employee?->full_name,
        'code' => $l->employee?->employee_code,
        'action' => $l->time_out ? 'TIME OUT' : 'TIME IN',
        'time' => ($l->time_out ?? $l->time_in)?->format('h:i:s A'),
        'method' => $l->method,
    ])->values()))"
    class="min-h-screen bg-[#071525] text-white"
>
    <header class="mx-auto flex max-w-6xl items-center justify-between px-5 py-5 border-b border-white/10">
        <div>
            <p class="text-xs font-semibold uppercase tracking-widest text-teal-300">{{ $store->store_code }} · Camera QR Terminal</p>
            <h1 class="text-xl font-bold">{{ $store->store_name }}</h1>
        </div>
        <div class="text-right">
            <p class="text-2xl font-bold tabular-nums tracking-wide" x-text="clock"></p>
            <p class="text-xs text-slate-400">Asia/Manila · 10s Cooldown Active</p>
        </div>
    </header>

    <main class="mx-auto grid max-w-6xl gap-6 px-5 py-8 lg:grid-cols-[1.15fr_.85fr]">
        {{-- Camera Scanner Panel --}}
        <section class="rounded-2xl border border-white/10 bg-[#0b1f33] p-6 space-y-5">
            <div class="flex items-center justify-between">
                <div>
                    <h2 class="text-lg font-bold">Scan Employee QR Badge</h2>
                    <p class="text-xs text-slate-300">Works over HTTPS or localhost using browser camera API (html5-qrcode).</p>
                </div>
                <span class="rounded-full px-3 py-1 text-xs font-semibold"
                      :class="cameraActive ? 'bg-emerald-500/20 text-emerald-300' : 'bg-slate-700 text-slate-300'"
                      x-text="cameraActive ? 'Camera Live' : 'Camera Idle'"></span>
            </div>

            <div class="relative overflow-hidden rounded-2xl border-2 border-dashed border-teal-500/40 bg-slate-950 min-h-72 flex items-center justify-center">
                <div id="qr-reader" class="w-full max-w-md mx-auto"></div>
                <p x-show="!cameraActive" class="absolute text-sm text-slate-400 px-6 text-center">
                    Click <strong>Start Camera Scanner</strong> below or paste/scan a QR token using a USB scanner.
                </p>
            </div>

            <div class="flex flex-wrap gap-3">
                <button @click="startCamera()" x-show="!cameraActive" class="rounded-xl bg-teal-600 px-5 py-3 text-sm font-semibold text-white hover:bg-teal-500">
                    Start Camera Scanner
                </button>
                <button @click="stopCamera()" x-show="cameraActive" style="display:none" class="rounded-xl border border-slate-500 px-5 py-3 text-sm font-semibold text-white hover:bg-white/10">
                    Stop Camera
                </button>
                <button @click="manualOpen = true" class="rounded-xl border border-amber-400/50 bg-amber-400/10 px-5 py-3 text-sm font-semibold text-amber-200 hover:bg-amber-400/20">
                    Manual Employee ID Fallback
                </button>
            </div>

            {{-- USB / Quick Token Input --}}
            <form @submit.prevent="submitToken(tokenInput)" class="flex gap-2 pt-2 border-t border-white/10">
                <input x-model="tokenInput" type="text" placeholder="Scan USB QR token or paste PGS-EMP-..." class="flex-1 rounded-xl border border-slate-600 bg-slate-900 px-4 py-2.5 text-sm text-white placeholder:text-slate-500">
                <button type="submit" :disabled="busy || !tokenInput.trim()" class="rounded-xl bg-teal-700 px-4 py-2.5 text-sm font-semibold text-white disabled:opacity-40">Verify</button>
            </form>

            {{-- Live Scan Result Banner --}}
            <div x-show="banner" style="display:none"
                 :class="{
                    'border-emerald-400/40 bg-emerald-500/15 text-emerald-100': banner?.ok,
                    'border-rose-400/40 bg-rose-500/15 text-rose-100': banner && !banner.ok
                 }"
                 class="rounded-xl border p-4 flex items-center justify-between gap-4">
                <div>
                    <p class="text-base font-bold" x-text="banner?.action || (banner?.ok ? 'RECORDED' : 'REJECTED')"></p>
                    <p class="text-sm mt-0.5" x-text="banner?.message"></p>
                </div>
                <span x-show="banner?.elapsed_ms" class="shrink-0 rounded-lg bg-black/30 px-2.5 py-1 font-mono text-xs" x-text="`${banner?.elapsed_ms} ms`"></span>
            </div>
        </section>

        {{-- Live Activity Feed --}}
        <section class="rounded-2xl border border-white/10 bg-[#0b1f33] p-6 flex flex-col">
            <div class="flex items-center justify-between mb-4">
                <h2 class="text-base font-bold">Today's Kiosk Activity</h2>
                <a href="{{ route('dashboard.index') }}" class="text-xs font-semibold text-teal-300 hover:underline">Dashboard →</a>
            </div>
            <div class="divide-y divide-white/10 flex-1 overflow-y-auto max-h-[28rem]">
                <template x-for="(item, idx) in feed" :key="idx">
                    <div class="py-3 flex items-center justify-between gap-3 text-sm">
                        <div class="min-w-0">
                            <p class="font-semibold text-white truncate" x-text="item.name"></p>
                            <p class="text-xs text-slate-400 font-mono" x-text="`${item.code} · ${item.method === 'manual_fallback' ? 'Manual' : 'QR'}`"></p>
                        </div>
                        <div class="text-right shrink-0">
                            <span class="inline-block rounded-full px-2.5 py-0.5 text-xs font-semibold"
                                  :class="item.action === 'TIME IN' ? 'bg-emerald-500/20 text-emerald-300' : 'bg-sky-500/20 text-sky-300'"
                                  x-text="item.action"></span>
                            <p class="text-xs text-slate-400 tabular-nums mt-0.5" x-text="item.time"></p>
                        </div>
                    </div>
                </template>
                <p x-show="feed.length === 0" class="py-10 text-center text-sm text-slate-400">Waiting for first scan today…</p>
            </div>
        </section>
    </main>

    {{-- Manual Employee ID Fallback Modal (FR-07) --}}
    <div x-show="manualOpen" style="display:none" class="fixed inset-0 z-50 flex items-center justify-center bg-black/70 p-4" @click.self="manualOpen = false">
        <div class="w-full max-w-md rounded-2xl border border-white/15 bg-[#0b1f33] p-6 text-white shadow-2xl">
            <h3 class="text-lg font-bold">Manual Employee ID Fallback</h3>
            <p class="mt-1 text-xs text-amber-200">This entry will be flagged as <code>manual_fallback</code> and recorded in the immutable audit log (FR-07).</p>
            <form @submit.prevent="submitManual()" class="mt-4 space-y-3">
                <div>
                    <label class="block text-xs font-semibold text-slate-300 mb-1">Employee ID Code</label>
                    <input x-model="manualCode" type="text" required placeholder="e.g. EMP-0001" class="w-full rounded-xl border border-slate-600 bg-slate-900 px-3.5 py-2.5 text-sm text-white uppercase">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-300 mb-1">Reason / Remark</label>
                    <input x-model="manualReason" type="text" placeholder="e.g. Lost/damaged QR badge" class="w-full rounded-xl border border-slate-600 bg-slate-900 px-3.5 py-2.5 text-sm text-white">
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="manualOpen = false" class="rounded-xl border border-slate-500 px-4 py-2 text-sm font-semibold">Cancel</button>
                    <button type="submit" :disabled="busy" class="rounded-xl bg-amber-600 px-4 py-2 text-sm font-semibold text-white hover:bg-amber-500 disabled:opacity-50">Submit & Audit</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function qrKiosk(storeCode, scanUrl, csrf, initialFeed) {
    return {
        clock: '',
        scanner: null,
        cameraActive: false,
        busy: false,
        lastScannedText: '',
        lastScannedAt: 0,
        tokenInput: '',
        manualOpen: false,
        manualCode: '',
        manualReason: '',
        banner: null,
        feed: initialFeed || [],
        init() {
            this.tick();
            setInterval(() => this.tick(), 1000);
        },
        tick() {
            this.clock = new Date().toLocaleTimeString('en-PH', { timeZone: 'Asia/Manila' });
        },
        async startCamera() {
            if (!window.Html5Qrcode) {
                this.banner = { ok: false, message: 'QR scanner library failed to load.' };
                return;
            }
            try {
                this.scanner = new window.Html5Qrcode('qr-reader');
                await this.scanner.start(
                    { facingMode: 'environment' },
                    { fps: 10, qrbox: { width: 220, height: 220 } },
                    (decodedText) => {
                        const now = Date.now();
                        if (decodedText === this.lastScannedText && (now - this.lastScannedAt) < 10000) return;
                        this.lastScannedText = decodedText;
                        this.lastScannedAt = now;
                        this.submitToken(decodedText);
                    },
                    () => {}
                );
                this.cameraActive = true;
            } catch (err) {
                this.banner = { ok: false, message: 'Camera unavailable or permission denied. Use Manual Fallback or USB scanner.' };
            }
        },
        async stopCamera() {
            if (this.scanner) {
                try { await this.scanner.stop(); await this.scanner.clear(); } catch (e) {}
                this.scanner = null;
            }
            this.cameraActive = false;
        },
        async submitToken(rawToken) {
            if (!rawToken || !rawToken.trim() || this.busy) return;
            await this.postScan({ method: 'qr', qr_token: rawToken.trim() });
            this.tokenInput = '';
        },
        async submitManual() {
            if (!this.manualCode.trim() || this.busy) return;
            const ok = await this.postScan({
                method: 'manual_fallback',
                employee_code: this.manualCode.trim(),
                reason: this.manualReason.trim() || 'Manual kiosk entry',
            });
            if (ok) {
                this.manualOpen = false;
                this.manualCode = '';
                this.manualReason = '';
            }
        },
        async postScan(payload) {
            this.busy = true;
            try {
                const res = await fetch(scanUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrf,
                    },
                    body: JSON.stringify(payload),
                });
                const data = await res.json();
                this.banner = data;
                if (data.ok && data.employee) {
                    this.feed.unshift({
                        name: data.employee.name,
                        code: data.employee.code,
                        action: data.action,
                        time: data.action === 'TIME IN' ? data.log.time_in : data.log.time_out,
                        method: data.log.method,
                    });
                    if (this.feed.length > 15) this.feed.pop();
                }
                return !!data.ok;
            } catch (e) {
                this.banner = { ok: false, message: 'Network error while communicating with server.' };
                return false;
            } finally {
                this.busy = false;
            }
        }
    };
}
</script>
@endsection
