<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Store;
use App\Models\StoreUser;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class ClientUserController extends Controller
{
    public function index(Request $request)
    {
        $query = User::whereIn('role', ['admin', 'client'])
            ->with(['storeAssignments.store:id,store_code,store_name,status']);

        if ($search = $request->string('search')->trim()->toString()) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }

        if ($role = $request->string('role')->trim()->toString()) {
            if (in_array($role, ['admin', 'client'], true)) {
                $query->where('role', $role);
            }
        }

        $users = $query->orderBy('role')->orderBy('name')->paginate(15)->withQueryString();
        $stores = Store::orderBy('store_name')->get(['id', 'store_code', 'store_name', 'status']);

        return view('admin.users.index', compact('users', 'stores'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8'],
            'role' => ['required', Rule::in(['admin', 'client'])],
            'store_id' => ['nullable', 'required_if:role,client', 'exists:stores,id'],
            'access_level' => ['nullable', 'required_if:role,client', Rule::in(['owner', 'manager'])],
        ]);

        DB::transaction(function () use ($validated) {
            $user = User::create([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'password' => Hash::make($validated['password']),
                'role' => $validated['role'],
                'status' => 'active',
            ]);

            if ($validated['role'] === 'client' && ! empty($validated['store_id'])) {
                StoreUser::create([
                    'store_id' => $validated['store_id'],
                    'user_id' => $user->id,
                    'access_level' => $validated['access_level'] ?? 'owner',
                    'assigned_at' => now(),
                ]);
            }

            AuditLog::record(
                action: 'user.provisioned',
                targetTable: 'users',
                targetId: $user->id,
                storeId: $validated['store_id'] ?? null,
                details: "Provisioned {$user->role} account {$user->email}".($validated['store_id'] ? " for store ID {$validated['store_id']}" : '').'.',
            );
        });

        return back()->with('success', 'User account provisioned successfully.');
    }

    public function toggleStatus(User $user)
    {
        if ($user->id === auth()->id()) {
            return back()->with('error', 'You cannot deactivate your own active administrator account.');
        }

        $newStatus = $user->status === 'active' ? 'inactive' : 'active';
        $user->update(['status' => $newStatus]);

        AuditLog::record(
            action: "user.{$newStatus}",
            targetTable: 'users',
            targetId: $user->id,
            storeId: null,
            details: "Set user {$user->email} status to {$newStatus}.",
        );

        return back()->with('success', "Account {$user->email} is now {$newStatus}.");
    }

    public function assignStore(Request $request, User $user)
    {
        abort_unless($user->isClient(), 422, 'Only client accounts can be assigned to store tenants.');

        $validated = $request->validate([
            'store_id' => ['required', 'exists:stores,id'],
            'access_level' => ['required', Rule::in(['owner', 'manager'])],
        ]);

        StoreUser::updateOrCreate(
            ['store_id' => $validated['store_id'], 'user_id' => $user->id],
            ['access_level' => $validated['access_level'], 'assigned_at' => now()]
        );

        AuditLog::record(
            action: 'store_user.assigned',
            targetTable: 'store_users',
            targetId: $user->id,
            storeId: $validated['store_id'],
            details: "Assigned {$user->email} as {$validated['access_level']} to store ID {$validated['store_id']}.",
        );

        return back()->with('success', 'Store assignment updated.');
    }
}
