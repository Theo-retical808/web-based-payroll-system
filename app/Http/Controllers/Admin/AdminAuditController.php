<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Store;
use Illuminate\Http\Request;

class AdminAuditController extends Controller
{
    public function index(Request $request)
    {
        $query = AuditLog::with(['user:id,name,email,role', 'store:id,store_code,store_name']);

        if ($storeId = $request->integer('store_id')) {
            $query->where('store_id', $storeId);
        }

        if ($search = $request->string('search')->trim()->toString()) {
            $query->where(function ($q) use ($search) {
                $q->where('action', 'like', "%{$search}%")
                    ->orWhere('target_table', 'like', "%{$search}%")
                    ->orWhere('ip_address', 'like', "%{$search}%");
            });
        }

        $logs = $query->latest('created_at')->paginate(25)->withQueryString();
        $stores = Store::orderBy('store_name')->get(['id', 'store_code', 'store_name']);

        return view('admin.audit.index', compact('logs', 'stores'));
    }
}
