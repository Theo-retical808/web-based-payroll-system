@extends('layouts.app')
@section('title', 'Exceptions & OT Approvals')
@section('page-title', 'DTR Exceptions & Overtime Approvals')

@section('content')
<div class="space-y-6" x-data="{ resolveLog: null }">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <p class="text-sm text-slate-600">Resolve unclosed Time In sessions flagged by BR-02 and approve or reject overtime hours before generating payroll.</p>
        <form method="POST" action="{{ route('attendance.scan-exceptions') }}">
            @csrf
            <button type="submit" class="rounded-xl bg-[#0b1f33] px-4 py-2.5 text-sm font-semibold text-white hover:bg-[#163653]">Flag Unclosed Sessions</button>
        </form>
    </div>

    {{-- Exceptions --}}
    <section class="rounded-xl border border-gray-200 bg-white overflow-hidden">
        <div class="px-5 py-4 border-b border-gray-100 flex items-center justify-between">
            <h2 class="text-sm font-semibold text-gray-900">Unclosed Sessions & DTR Exceptions ({{ $exceptions->count() }})</h2>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-100 text-xs">
                <thead class="bg-slate-50 uppercase text-slate-600">
                    <tr>
                        <th class="px-4 py-3 text-left">Date</th>
                        <th class="px-4 py-3 text-left">Employee</th>
                        <th class="px-4 py-3 text-left">Recorded In</th>
                        <th class="px-4 py-3 text-left">Remarks</th>
                        <th class="px-4 py-3 text-center">Status</th>
                        <th class="px-4 py-3 text-right">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse ($exceptions as $log)
                        <tr>
                            <td class="px-4 py-3 whitespace-nowrap">{{ $log->log_date->format('M j, Y') }}</td>
                            <td class="px-4 py-3 font-semibold text-slate-900">{{ $log->employee?->full_name }} <span class="font-mono font-normal text-slate-500">({{ $log->employee?->employee_code }})</span></td>
                            <td class="px-4 py-3 tabular-nums">{{ $log->time_in?->format('Y-m-d h:i A') }}</td>
                            <td class="px-4 py-3 text-slate-600">{{ $log->remarks ?? 'Awaiting Time Out' }}</td>
                            <td class="px-4 py-3 text-center"><x-badge :status="$log->statusLabel()" size="sm" /></td>
                            <td class="px-4 py-3 text-right">
                                <button @click="resolveLog = @js([
                                    'id' => $log->id,
                                    'name' => $log->employee?->full_name,
                                    'date' => $log->log_date->toDateString(),
                                    'time_in' => $log->time_in?->format('Y-m-d\TH:i'),
                                    'time_out' => $log->log_date->toDateString().'T17:00',
                                ])" class="rounded-lg bg-teal-700 px-3 py-1.5 font-semibold text-white hover:bg-teal-800">Resolve</button>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-4 py-8 text-center text-gray-500">No open DTR exceptions. All sessions are clean!</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    {{-- Pending OT --}}
    <section class="rounded-xl border border-gray-200 bg-white overflow-hidden">
        <div class="px-5 py-4 border-b border-gray-100">
            <h2 class="text-sm font-semibold text-gray-900">Pending Overtime Approvals ({{ $pendingOt->count() }})</h2>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-100 text-xs">
                <thead class="bg-slate-50 uppercase text-slate-600">
                    <tr>
                        <th class="px-4 py-3 text-left">Date</th>
                        <th class="px-4 py-3 text-left">Employee</th>
                        <th class="px-4 py-3 text-left">Shift Window</th>
                        <th class="px-4 py-3 text-right">OT Hours</th>
                        <th class="px-4 py-3 text-right">Decision</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse ($pendingOt as $log)
                        <tr>
                            <td class="px-4 py-3 whitespace-nowrap">{{ $log->log_date->format('M j, Y') }}</td>
                            <td class="px-4 py-3 font-semibold text-slate-900">{{ $log->employee?->full_name }}</td>
                            <td class="px-4 py-3 tabular-nums">{{ $log->time_in?->format('h:i A') }} – {{ $log->time_out?->format('h:i A') }}</td>
                            <td class="px-4 py-3 text-right font-bold text-teal-800 tabular-nums">{{ number_format((float)$log->ot_hrs, 2) }} hrs</td>
                            <td class="px-4 py-3 text-right space-x-2 whitespace-nowrap">
                                <form method="POST" action="{{ route('attendance.approve-ot', $log) }}" class="inline">
                                    @csrf
                                    <button type="submit" class="rounded-lg bg-emerald-700 px-3 py-1 font-semibold text-white hover:bg-emerald-800">Approve</button>
                                </form>
                                <form method="POST" action="{{ route('attendance.reject-ot', $log) }}" class="inline">
                                    @csrf
                                    <button type="submit" class="rounded-lg border border-rose-300 px-3 py-1 font-semibold text-rose-700 hover:bg-rose-50">Reject</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-4 py-8 text-center text-gray-500">No pending overtime logs.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    {{-- Resolve Exception Modal --}}
    <div x-show="resolveLog" style="display:none" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4" @click.self="resolveLog = null">
        <template x-if="resolveLog">
            <div class="w-full max-w-md rounded-2xl bg-white p-6 shadow-xl">
                <h3 class="text-lg font-bold text-slate-900">Resolve DTR Exception</h3>
                <p class="text-xs text-slate-600 mt-1" x-text="`${resolveLog.name} · ${resolveLog.date}`"></p>
                <form method="POST" :action="`{{ url('/attendance') }}/${resolveLog.id}/resolve`" class="mt-4 space-y-3">
                    @csrf
                    <div><label class="block text-xs font-semibold text-slate-700 mb-1">Verified Time In</label><input type="datetime-local" name="time_in" required x-model="resolveLog.time_in" class="w-full"></div>
                    <div><label class="block text-xs font-semibold text-slate-700 mb-1">Verified Time Out</label><input type="datetime-local" name="time_out" required x-model="resolveLog.time_out" class="w-full"></div>
                    <label class="inline-flex items-center gap-2 text-xs font-medium text-slate-700">
                        <input type="checkbox" name="ot_approved" value="1" class="rounded border-slate-300 text-teal-700"> Approve resulting overtime (if any)
                    </label>
                    <div><label class="block text-xs font-semibold text-slate-700 mb-1">Resolution Note</label><input type="text" name="remarks" placeholder="Verified by manager via CCTV / logbook" class="w-full"></div>
                    <div class="flex justify-end gap-2 pt-3">
                        <button type="button" @click="resolveLog = null" class="rounded-xl border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-700">Cancel</button>
                        <button type="submit" class="rounded-xl bg-teal-700 px-4 py-2 text-sm font-semibold text-white hover:bg-teal-800">Save & Recalculate</button>
                    </div>
                </form>
            </div>
        </template>
    </div>
</div>
@endsection
