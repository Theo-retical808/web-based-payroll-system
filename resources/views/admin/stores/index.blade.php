@extends('layouts.app')
@section('title', 'Store Tenants')
@section('page-title', 'Store Tenant Management')

@section('content')
<div class="space-y-6" x-data="{ showCreate: false, editStore: null }">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <form method="GET" class="flex flex-wrap items-center gap-2">
            <input type="text" name="search" value="{{ request('search') }}" placeholder="Search store name or code..." class="w-64">
            <select name="status" onchange="this.form.submit()">
                <option value="">All statuses</option>
                <option value="active" @selected(request('status') === 'active')>Active</option>
                <option value="suspended" @selected(request('status') === 'suspended')>Suspended</option>
            </select>
            <button type="submit" class="rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50">Filter</button>
        </form>
        <button @click="showCreate = true" class="rounded-xl bg-teal-700 px-4 py-2.5 text-sm font-semibold text-white hover:bg-teal-800">+ Register Store Tenant</button>
    </div>

    <div class="rounded-xl border border-gray-200 bg-white overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-200 text-sm">
            <thead class="bg-slate-50 text-xs uppercase text-slate-600">
                <tr>
                    <th class="px-4 py-3 text-left font-semibold">Code</th>
                    <th class="px-4 py-3 text-left font-semibold">Store Name</th>
                    <th class="px-4 py-3 text-left font-semibold">Business Type</th>
                    <th class="px-4 py-3 text-left font-semibold">Address</th>
                    <th class="px-4 py-3 text-center font-semibold">Users</th>
                    <th class="px-4 py-3 text-center font-semibold">Status</th>
                    <th class="px-4 py-3 text-right font-semibold">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @forelse ($stores as $store)
                    <tr class="hover:bg-slate-50">
                        <td class="px-4 py-3 font-mono font-semibold text-slate-900">{{ $store->store_code }}</td>
                        <td class="px-4 py-3 font-semibold text-slate-900">{{ $store->store_name }}</td>
                        <td class="px-4 py-3 text-slate-600">{{ $store->business_type }}</td>
                        <td class="px-4 py-3 text-slate-600 max-w-xs truncate">{{ $store->address }}</td>
                        <td class="px-4 py-3 text-center font-semibold">{{ $store->store_users_count }}</td>
                        <td class="px-4 py-3 text-center"><x-badge :status="$store->status" /></td>
                        <td class="px-4 py-3 text-right space-x-2 whitespace-nowrap">
                            <button
                                @click="editStore = @js($store)"
                                class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-100"
                            >Edit</button>
                            <form method="POST" action="{{ route('admin.stores.toggle', $store) }}" class="inline">
                                @csrf
                                <button type="submit" class="rounded-lg border px-3 py-1.5 text-xs font-semibold {{ $store->isActive() ? 'border-rose-300 text-rose-700 hover:bg-rose-50' : 'border-emerald-300 text-emerald-700 hover:bg-emerald-50' }}">
                                    {{ $store->isActive() ? 'Suspend' : 'Activate' }}
                                </button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="px-4 py-8 text-center text-gray-500">No stores match your filter.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{ $stores->links() }}

    {{-- Create Modal --}}
    <div x-show="showCreate" style="display:none" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4" @click.self="showCreate = false">
        <div class="w-full max-w-lg rounded-2xl bg-white p-6 shadow-xl">
            <h3 class="text-lg font-bold text-slate-900">Register Store Tenant</h3>
            <form method="POST" action="{{ route('admin.stores.store') }}" class="mt-4 space-y-3">
                @csrf
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Store Code</label>
                        <input type="text" name="store_code" required placeholder="e.g. STR-003" class="w-full">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Status</label>
                        <select name="status" class="w-full">
                            <option value="active">Active</option>
                            <option value="suspended">Suspended</option>
                        </select>
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Store Name</label>
                    <input type="text" name="store_name" required placeholder="Business Name" class="w-full">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Business Type</label>
                    <input type="text" name="business_type" required placeholder="Retail / Bakery / Pharmacy..." class="w-full">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Address</label>
                    <textarea name="address" rows="2" required class="w-full"></textarea>
                </div>
                <div class="flex justify-end gap-2 pt-3">
                    <button type="button" @click="showCreate = false" class="rounded-xl border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-700">Cancel</button>
                    <button type="submit" class="rounded-xl bg-teal-700 px-4 py-2 text-sm font-semibold text-white hover:bg-teal-800">Register Store</button>
                </div>
            </form>
        </div>
    </div>

    {{-- Edit Modal --}}
    <div x-show="editStore" style="display:none" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4" @click.self="editStore = null">
        <template x-if="editStore">
            <div class="w-full max-w-lg rounded-2xl bg-white p-6 shadow-xl">
                <h3 class="text-lg font-bold text-slate-900">Edit Store Tenant</h3>
                <form method="POST" :action="`{{ url('/admin/stores') }}/${editStore.id}`" class="mt-4 space-y-3">
                    @csrf
                    @method('PUT')
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Store Code</label>
                            <input type="text" name="store_code" required :value="editStore.store_code" class="w-full">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Status</label>
                            <select name="status" class="w-full" x-model="editStore.status">
                                <option value="active">Active</option>
                                <option value="suspended">Suspended</option>
                            </select>
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Store Name</label>
                        <input type="text" name="store_name" required :value="editStore.store_name" class="w-full">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Business Type</label>
                        <input type="text" name="business_type" required :value="editStore.business_type" class="w-full">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Address</label>
                        <textarea name="address" rows="2" required class="w-full" x-text="editStore.address"></textarea>
                    </div>
                    <div class="flex justify-end gap-2 pt-3">
                        <button type="button" @click="editStore = null" class="rounded-xl border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-700">Cancel</button>
                        <button type="submit" class="rounded-xl bg-teal-700 px-4 py-2 text-sm font-semibold text-white hover:bg-teal-800">Save Changes</button>
                    </div>
                </form>
            </div>
        </template>
    </div>
</div>
@endsection
