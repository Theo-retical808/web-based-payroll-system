@extends('layouts.app')
@section('title', 'Client Account Provisioning')
@section('page-title', 'Client Account Provisioning')

@section('content')
<div class="space-y-6" x-data="{ showCreate: false, roleType: 'client', assignUser: null }">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <form method="GET" class="flex flex-wrap items-center gap-2">
            <input type="text" name="search" value="{{ request('search') }}" placeholder="Search name or email..." class="w-64">
            <select name="role" onchange="this.form.submit()">
                <option value="">All platform roles</option>
                <option value="admin" @selected(request('role') === 'admin')>System Admin</option>
                <option value="client" @selected(request('role') === 'client')>Client (Store Owner/Manager)</option>
            </select>
            <button type="submit" class="rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700">Filter</button>
        </form>
        <button @click="showCreate = true" class="rounded-xl bg-teal-700 px-4 py-2.5 text-sm font-semibold text-white hover:bg-teal-800">+ Provision Account</button>
    </div>

    <div class="rounded-xl border border-gray-200 bg-white overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-200 text-sm">
            <thead class="bg-slate-50 text-xs uppercase text-slate-600">
                <tr>
                    <th class="px-4 py-3 text-left font-semibold">User</th>
                    <th class="px-4 py-3 text-left font-semibold">Role</th>
                    <th class="px-4 py-3 text-left font-semibold">Assigned Store Tenants</th>
                    <th class="px-4 py-3 text-center font-semibold">Status</th>
                    <th class="px-4 py-3 text-right font-semibold">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @foreach ($users as $u)
                    <tr class="hover:bg-slate-50">
                        <td class="px-4 py-3">
                            <p class="font-semibold text-slate-900">{{ $u->name }}</p>
                            <p class="text-xs text-slate-500">{{ $u->email }}</p>
                        </td>
                        <td class="px-4 py-3"><x-badge :status="$u->role" /></td>
                        <td class="px-4 py-3">
                            @if ($u->isAdmin())
                                <span class="text-xs text-slate-500 italic">Platform-wide (no store payroll access)</span>
                            @else
                                <div class="flex flex-wrap gap-1.5">
                                    @forelse ($u->storeAssignments as $a)
                                        <span class="inline-flex items-center gap-1 rounded-lg bg-slate-100 px-2.5 py-1 text-xs font-medium text-slate-800">
                                            {{ $a->store?->store_name }} ({{ $a->access_level }})
                                        </span>
                                    @empty
                                        <span class="text-xs text-rose-600">Unassigned</span>
                                    @endforelse
                                </div>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-center"><x-badge :status="$u->status" /></td>
                        <td class="px-4 py-3 text-right space-x-2 whitespace-nowrap">
                            @if ($u->isClient())
                                <button @click="assignUser = @js(['id' => $u->id, 'name' => $u->name])" class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-100">Assign Store</button>
                            @endif
                            @if ($u->id !== auth()->id())
                                <form method="POST" action="{{ route('admin.users.toggle', $u) }}" class="inline">
                                    @csrf
                                    <button type="submit" class="rounded-lg border px-3 py-1.5 text-xs font-semibold {{ $u->isActive() ? 'border-rose-300 text-rose-700 hover:bg-rose-50' : 'border-emerald-300 text-emerald-700 hover:bg-emerald-50' }}">
                                        {{ $u->isActive() ? 'Deactivate' : 'Activate' }}
                                    </button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    {{ $users->links() }}

    {{-- Create User Modal --}}
    <div x-show="showCreate" style="display:none" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4" @click.self="showCreate = false">
        <div class="w-full max-w-lg rounded-2xl bg-white p-6 shadow-xl">
            <h3 class="text-lg font-bold text-slate-900">Provision Platform Account</h3>
            <form method="POST" action="{{ route('admin.users.store') }}" class="mt-4 space-y-3">
                @csrf
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Full Name</label>
                    <input type="text" name="name" required class="w-full">
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Email</label>
                        <input type="email" name="email" required class="w-full">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Initial Password</label>
                        <input type="password" name="password" minlength="8" required class="w-full">
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Role</label>
                    <select name="role" x-model="roleType" class="w-full">
                        <option value="client">Client (Store Owner / Manager)</option>
                        <option value="admin">System Administrator</option>
                    </select>
                </div>
                <div x-show="roleType === 'client'" class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Store Tenant</label>
                        <select name="store_id" class="w-full">
                            @foreach ($stores as $store)
                                <option value="{{ $store->id }}">{{ $store->store_name }} ({{ $store->store_code }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Access Level</label>
                        <select name="access_level" class="w-full">
                            <option value="owner">Owner</option>
                            <option value="manager">Manager</option>
                        </select>
                    </div>
                </div>
                <div class="flex justify-end gap-2 pt-3">
                    <button type="button" @click="showCreate = false" class="rounded-xl border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-700">Cancel</button>
                    <button type="submit" class="rounded-xl bg-teal-700 px-4 py-2 text-sm font-semibold text-white hover:bg-teal-800">Create Account</button>
                </div>
            </form>
        </div>
    </div>

    {{-- Assign Store Modal --}}
    <div x-show="assignUser" style="display:none" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4" @click.self="assignUser = null">
        <template x-if="assignUser">
            <div class="w-full max-w-md rounded-2xl bg-white p-6 shadow-xl">
                <h3 class="text-lg font-bold text-slate-900">Assign Store Tenant</h3>
                <p class="text-xs text-slate-600 mt-1">Assigning store access for <strong x-text="assignUser.name"></strong>.</p>
                <form method="POST" :action="`{{ url('/admin/users') }}/${assignUser.id}/assign-store`" class="mt-4 space-y-3">
                    @csrf
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Store Tenant</label>
                        <select name="store_id" required class="w-full">
                            @foreach ($stores as $store)
                                <option value="{{ $store->id }}">{{ $store->store_name }} ({{ $store->store_code }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Access Level</label>
                        <select name="access_level" required class="w-full">
                            <option value="owner">Owner</option>
                            <option value="manager">Manager</option>
                        </select>
                    </div>
                    <div class="flex justify-end gap-2 pt-3">
                        <button type="button" @click="assignUser = null" class="rounded-xl border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-700">Cancel</button>
                        <button type="submit" class="rounded-xl bg-teal-700 px-4 py-2 text-sm font-semibold text-white hover:bg-teal-800">Assign</button>
                    </div>
                </form>
            </div>
        </template>
    </div>
</div>
@endsection
