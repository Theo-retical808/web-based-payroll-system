<div class="space-y-4">
    <div class="flex flex-wrap items-center gap-3">
        <input type="text" wire:model.live.debounce.300ms="search" placeholder="Search name, code, or position..." class="w-72">
        <select wire:model.live="status">
            <option value="active">Active</option>
            <option value="archived">Archived</option>
            <option value="all">All Statuses</option>
        </select>
        <select wire:model.live="wageSchemeId">
            <option value="">All Wage Schemes</option>
            @foreach ($wageSchemes as $ws)
                <option value="{{ $ws->id }}">{{ $ws->scheme_name }}</option>
            @endforeach
        </select>
    </div>

    <div class="rounded-xl border border-gray-200 bg-white overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-200 text-sm">
            <thead class="bg-slate-50 text-xs uppercase text-slate-600">
                <tr>
                    <th class="px-4 py-3 text-left font-semibold">Employee</th>
                    <th class="px-4 py-3 text-left font-semibold">Position</th>
                    <th class="px-4 py-3 text-left font-semibold">Wage Scheme</th>
                    <th class="px-4 py-3 text-left font-semibold">Shift</th>
                    <th class="px-4 py-3 text-center font-semibold">Portal</th>
                    <th class="px-4 py-3 text-center font-semibold">Status</th>
                    <th class="px-4 py-3 text-right font-semibold">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @forelse ($employees as $emp)
                    <tr class="hover:bg-slate-50">
                        <td class="px-4 py-3">
                            <p class="font-semibold text-slate-900">{{ $emp->full_name }}</p>
                            <p class="font-mono text-xs text-slate-500">{{ $emp->employee_code }}</p>
                        </td>
                        <td class="px-4 py-3 text-slate-700">{{ $emp->position }}</td>
                        <td class="px-4 py-3">
                            <p class="font-medium text-slate-900">{{ $emp->wageScheme?->scheme_name }}</p>
                            <p class="text-xs text-slate-500">₱{{ number_format((float) $emp->wageScheme?->base_rate, 2) }} / {{ $emp->wageScheme?->pay_basis }}</p>
                        </td>
                        <td class="px-4 py-3 text-xs text-slate-600">{{ $emp->workSchedule?->shift_name }}</td>
                        <td class="px-4 py-3 text-center text-xs">
                            @if ($emp->user)
                                <span class="rounded-full bg-sky-100 px-2 py-0.5 font-semibold text-sky-800">Active</span>
                            @else
                                <span class="text-slate-400">—</span>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-center"><x-badge :status="$emp->status" size="sm" /></td>
                        <td class="px-4 py-3 text-right">
                            <a href="{{ route('employees.show', $emp) }}" class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-100">Profile & QR →</a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="px-4 py-8 text-center text-gray-500">No employees found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{ $employees->links() }}
</div>
