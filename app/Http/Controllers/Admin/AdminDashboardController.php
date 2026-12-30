<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Store;
use App\Models\User;

class AdminDashboardController extends Controller
{
    /**
     * Platform-level overview strictly excluding store wage rates,
     * employee 201 details, attendance logs, and payroll records (RA 10173 / BR-06).
     */
    public function index()
    {
        $stats = [
            'total_stores' => Store::count(),
            'active_stores' => Store::where('status', 'active')->count(),
            'suspended_stores' => Store::where('status', 'suspended')->count(),
            'client_accounts' => User::where('role', 'client')->count(),
            'active_clients' => User::where('role', 'client')->where('status', 'active')->count(),
            'audit_events_today' => AuditLog::whereDate('created_at', today())->count(),
        ];

        $stores = Store::withCount('storeUsers')
            ->latest()
            ->take(8)
            ->get();

        $recentAudits = AuditLog::with(['user:id,name,email,role', 'store:id,store_code,store_name'])
            ->latest('created_at')
            ->take(10)
            ->get();

        return view('admin.dashboard', compact('stats', 'stores', 'recentAudits'));
    }
}
