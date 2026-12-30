@extends('layouts.app')
@section('title', 'Work Schedules')
@section('page-title', 'Work Schedules & Shift Templates')

@section('content')
<div class="space-y-6" x-data="{ showCreate: false, editShift: null }">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <p class="text-sm text-slate-600">Define shift start/end times and break durations used automatically by the DTR calculation engine. Overnight shifts are supported.</p>
        <button @click="showCreate = true" class="shrink-0 rounded-xl bg-teal-700 px-4 py-2.5 text-sm font-semibold text-white hover:bg-teal-800">+ New Shift</button>
    </div>

    <div class="rounded-xl border border-gray-200 bg-white overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-200 text-sm">
            <thead class="bg-slate-50 text-xs uppercase text-slate-600">
                <tr>
                    <th class="px-4 py-3 text-left font-semibold">Shift Name</th>
                    <th class="px-4 py-3 text-left font-semibold">Time In</th>
                    <th class="px-4 py-3 text-left font-semibold">Time Out</th>
                    <th class="px-4 py-3 text-center font-semibold">Break (mins)</th>
                    <th class="px-4 py-3 text-center font-semibold">Std. Daily Hours</th>
                    <th class="px-4 py-3 text-center font-semibold">Employees</th>
                    <th class="px-4 py-3 text-right font-semibold">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @forelse ($schedules as $s)
                    <tr class="hover:bg-slate-50">
                        <td class="px-4 py-3 font-semibold text-slate-900">{{ $s->shift_name }}</td>
                        <td class="px-4 py-3 tabular-nums">{{ \Carbon\Carbon::parse($s->time_in)->format('h:i A') }}</td>
                        <td class="px-4 py-3 tabular-nums">{{ \Carbon\Carbon::parse($s->time_out)->format('h:i A') }}</td>
                        <td class="px-4 py-3 text-center tabular-nums">{{ $s->break_mins }}</td>
                        <td class="px-4 py-3 text-center font-semibold text-teal-800 tabular-nums">{{ number_format($s->standardDailyHours(), 2) }} hrs</td>
                        <td class="px-4 py-3 text-center">{{ $s->employees_count }}</td>
                        <td class="px-4 py-3 text-right space-x-2 whitespace-nowrap">
                            <button @click="editShift = @js([
                                'id' => $s->id,
                                'shift_name' => $s->shift_name,
                                'time_in' => substr($s->time_in, 0, 5),
                                'time_out' => substr($s->time_out, 0, 5),
                                'break_mins' => $s->break_mins,
                            ])" class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-100">Edit</button>
                            @if ($s->employees_count === 0)
                                <form method="POST" action="{{ route('work-schedules.destroy', $s) }}" class="inline" onsubmit="return confirm('Delete this shift?')">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="rounded-lg border border-rose-300 px-3 py-1.5 text-xs font-semibold text-rose-700 hover:bg-rose-50">Delete</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="px-4 py-8 text-center text-gray-500">No shifts configured yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div x-show="showCreate" style="display:none" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4" @click.self="showCreate = false">
        <div class="w-full max-w-md rounded-2xl bg-white p-6 shadow-xl">
            <h3 class="text-lg font-bold text-slate-900">Create Work Schedule</h3>
            <form method="POST" action="{{ route('work-schedules.store') }}" class="mt-4 space-y-3">
                @csrf
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Shift Name</label>
                    <input type="text" name="shift_name" required placeholder="e.g. Standard 8-5" class="w-full">
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div><label class="block text-xs font-semibold text-slate-700 mb-1">Time In</label><input type="time" name="time_in" value="08:00" required class="w-full"></div>
                    <div><label class="block text-xs font-semibold text-slate-700 mb-1">Time Out</label><input type="time" name="time_out" value="17:00" required class="w-full"></div>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Break Duration (minutes)</label>
                    <input type="number" name="break_mins" min="0" max="240" value="60" required class="w-full">
                </div>
                <div class="flex justify-end gap-2 pt-3">
                    <button type="button" @click="showCreate = false" class="rounded-xl border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-700">Cancel</button>
                    <button type="submit" class="rounded-xl bg-teal-700 px-4 py-2 text-sm font-semibold text-white hover:bg-teal-800">Save Shift</button>
                </div>
            </form>
        </div>
    </div>

    <div x-show="editShift" style="display:none" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4" @click.self="editShift = null">
        <template x-if="editShift">
            <div class="w-full max-w-md rounded-2xl bg-white p-6 shadow-xl">
                <h3 class="text-lg font-bold text-slate-900">Edit Work Schedule</h3>
                <form method="POST" :action="`{{ url('/work-schedules') }}/${editShift.id}`" class="mt-4 space-y-3">
                    @csrf @method('PUT')
                    <div><label class="block text-xs font-semibold text-slate-700 mb-1">Shift Name</label><input type="text" name="shift_name" required x-model="editShift.shift_name" class="w-full"></div>
                    <div class="grid grid-cols-2 gap-3">
                        <div><label class="block text-xs font-semibold text-slate-700 mb-1">Time In</label><input type="time" name="time_in" required x-model="editShift.time_in" class="w-full"></div>
                        <div><label class="block text-xs font-semibold text-slate-700 mb-1">Time Out</label><input type="time" name="time_out" required x-model="editShift.time_out" class="w-full"></div>
                    </div>
                    <div><label class="block text-xs font-semibold text-slate-700 mb-1">Break Duration (minutes)</label><input type="number" name="break_mins" min="0" max="240" required x-model="editShift.break_mins" class="w-full"></div>
                    <div class="flex justify-end gap-2 pt-3">
                        <button type="button" @click="editShift = null" class="rounded-xl border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-700">Cancel</button>
                        <button type="submit" class="rounded-xl bg-teal-700 px-4 py-2 text-sm font-semibold text-white hover:bg-teal-800">Update Shift</button>
                    </div>
                </form>
            </div>
        </template>
    </div>
</div>
@endsection
