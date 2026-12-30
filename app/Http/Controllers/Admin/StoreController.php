<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Store;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class StoreController extends Controller
{
    public function index(Request $request)
    {
        $query = Store::withCount('storeUsers');

        if ($search = $request->string('search')->trim()->toString()) {
            $query->where(function ($q) use ($search) {
                $q->where('store_name', 'like', "%{$search}%")
                    ->orWhere('store_code', 'like', "%{$search}%")
                    ->orWhere('business_type', 'like', "%{$search}%");
            });
        }

        if ($status = $request->string('status')->trim()->toString()) {
            $query->where('status', $status);
        }

        $stores = $query->orderBy('store_name')->paginate(12)->withQueryString();

        return view('admin.stores.index', compact('stores'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'store_code' => ['required', 'string', 'max:32', 'alpha_dash', 'unique:stores,store_code'],
            'store_name' => ['required', 'string', 'max:150'],
            'business_type' => ['required', 'string', 'max:100'],
            'address' => ['required', 'string', 'max:500'],
            'status' => ['required', Rule::in(['active', 'suspended'])],
        ]);

        $validated['store_code'] = strtoupper($validated['store_code']);

        $store = Store::create($validated);

        AuditLog::record(
            action: 'store.created',
            targetTable: 'stores',
            targetId: $store->id,
            storeId: $store->id,
            details: "Registered store tenant {$store->store_code} ({$store->store_name}).",
        );

        return back()->with('success', "Store {$store->store_name} registered successfully.");
    }

    public function update(Request $request, Store $store)
    {
        $validated = $request->validate([
            'store_code' => ['required', 'string', 'max:32', 'alpha_dash', Rule::unique('stores', 'store_code')->ignore($store->id)],
            'store_name' => ['required', 'string', 'max:150'],
            'business_type' => ['required', 'string', 'max:100'],
            'address' => ['required', 'string', 'max:500'],
            'status' => ['required', Rule::in(['active', 'suspended'])],
        ]);

        $validated['store_code'] = strtoupper($validated['store_code']);

        $store->update($validated);

        AuditLog::record(
            action: 'store.updated',
            targetTable: 'stores',
            targetId: $store->id,
            storeId: $store->id,
            details: "Updated store tenant {$store->store_code} ({$store->store_name}) — status: {$store->status}.",
        );

        return back()->with('success', "Store {$store->store_name} updated.");
    }

    public function toggleStatus(Store $store)
    {
        $newStatus = $store->status === 'active' ? 'suspended' : 'active';
        $store->update(['status' => $newStatus]);

        AuditLog::record(
            action: "store.{$newStatus}",
            targetTable: 'stores',
            targetId: $store->id,
            storeId: $store->id,
            details: "Changed store {$store->store_code} status to {$newStatus}.",
        );

        return back()->with('success', "Store {$store->store_name} is now {$newStatus}.");
    }
}
