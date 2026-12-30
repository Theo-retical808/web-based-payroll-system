<?php

namespace App\Http\Controllers;

use App\Models\Store;
use Illuminate\Http\Request;

class StoreSwitcherController extends Controller
{
    public function switch(Request $request)
    {
        $validated = $request->validate([
            'store_id' => ['required', 'integer', 'exists:stores,id'],
        ]);

        $user = auth()->user();
        abort_unless($user->isClient(), 403);

        $allowed = $user->storeAssignments()
            ->where('store_id', $validated['store_id'])
            ->whereHas('store', fn ($q) => $q->where('status', 'active'))
            ->exists();

        abort_unless($allowed, 403, 'You are not assigned to this store tenant.');

        $request->session()->put('active_store_id', (int) $validated['store_id']);
        $store = Store::find($validated['store_id']);

        return back()->with('success', "Switched active store to {$store->store_name}.");
    }
}
