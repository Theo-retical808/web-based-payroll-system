<?php

namespace App\Http\Middleware;

use App\Models\AuditLog;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class BlockAdminStoreData
{
    /**
     * BR-06 / RA 10173 (Data Privacy Act of 2012):
     * System Administrators are strictly blocked at the middleware level from
     * viewing or altering store-level wage rates, employee 201 details,
     * attendance logs, or payroll records.
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (Auth::check() && Auth::user()->isAdmin()) {
            AuditLog::record(
                action: 'security.privacy_boundary_blocked',
                targetTable: 'payroll_records',
                targetId: null,
                storeId: null,
                details: 'Blocked System Admin access attempt to protected store data route: '.$request->path(),
                userId: Auth::id(),
            );

            abort(403, 'Access denied under RA 10173 (Data Privacy Act of 2012). System Administrators cannot access store-level compensation, employee 201, attendance, or payroll records.');
        }

        return $next($request);
    }
}
