<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use Illuminate\Http\Request;

class StoreAuditController extends Controller
{
    public function index(Request $request)
    {
        $storeId = auth()->user()->active_store_id;

        $query = AuditLog::with('user:id,name,email,role')
            ->where('store_id', $storeId);

        if ($search = $request->string('search')->trim()->toString()) {
            $query->where(function ($q) use ($search) {
                $q->where('action', 'like', "%{$search}%")
                    ->orWhere('target_table', 'like', "%{$search}%")
                    ->orWhere('details', 'like', "%{$search}%");
            });
        }

        $logs = $query->latest('created_at')->paginate(25)->withQueryString();

        return view('audit.index', compact('logs'));
    }
}
