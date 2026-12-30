@extends('layouts.app')
@section('title', 'Global Audit Logs')
@section('page-title', 'Global Audit Trail (Immutable)')

@section('content')
<div class="space-y-5">
    <form method="GET" class="flex flex-wrap items-center gap-2">
        <input type="text" name="search" value="{{ request('search') }}" placeholder="Search action, table, or IP..." class="w-64">
        <select name="store_id" onchange="this.form.submit()">
            <option value="">All tenants & platform</option>
            @foreach ($stores as $store)
                <option value="{{ $store->id }}" @selected(request('store_id') == $store->id)>{{ $store->store_name }}</option>
            @endforeach
        </select>
        <button type="submit" class="rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700">Filter</button>
    </form>

    <div class="rounded-xl border border-gray-200 bg-white overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-200 text-xs">
            <thead class="bg-slate-50 uppercase text-slate-600">
                <tr>
                    <th class="px-4 py-3 text-left font-semibold">Timestamp</th>
                    <th class="px-4 py-3 text-left font-semibold">Actor</th>
                    <th class="px-4 py-3 text-left font-semibold">Store</th>
                    <th class="px-4 py-3 text-left font-semibold">Action</th>
                    <th class="px-4 py-3 text-left font-semibold">Target</th>
                    <th class="px-4 py-3 text-left font-semibold">IP</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @forelse ($logs as $log)
                    <tr class="hover:bg-slate-50">
                        <td class="px-4 py-2.5 tabular-nums whitespace-nowrap text-slate-600">{{ $log->created_at?->format('Y-m-d H:i:s') }}</td>
                        <td class="px-4 py-2.5 text-slate-900">{{ $log->user?->email ?? 'System/Kiosk' }}</td>
                        <td class="px-4 py-2.5 text-slate-600">{{ $log->store?->store_code ?? 'Platform' }}</td>
                        <td class="px-4 py-2.5 font-mono font-semibold text-teal-800">{{ $log->action }}</td>
                        <td class="px-4 py-2.5 font-mono text-slate-600">{{ $log->target_table }}@if($log->target_id)#{{ $log->target_id }}@endif</td>
                        <td class="px-4 py-2.5 tabular-nums text-slate-500">{{ $log->ip_address }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-4 py-8 text-center text-gray-500">No audit records found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{ $logs->links() }}
</div>
@endsection
