<?php

namespace App\Http\Controllers;

use App\Models\AttendanceLog;
use App\Models\Store;
use App\Services\AttendanceService;
use Illuminate\Http\Request;

class KioskController extends Controller
{
    public function show(string $storeCode)
    {
        $store = Store::where('store_code', strtoupper($storeCode))
            ->where('status', 'active')
            ->firstOrFail();

        // If authenticated as a client, ensure they belong to this store.
        if (auth()->check() && auth()->user()->isClient() && auth()->user()->active_store_id !== $store->id) {
            abort(403, 'You are not authorized to open the kiosk for another store tenant.');
        }

        $recentLogs = AttendanceLog::withoutGlobalScope('store_tenant')
            ->with('employee:id,employee_code,full_name,position')
            ->where('store_id', $store->id)
            ->whereDate('log_date', today()->toDateString())
            ->latest('updated_at')
            ->take(8)
            ->get();

        return view('kiosk.terminal', compact('store', 'recentLogs'));
    }

    public function scan(Request $request, string $storeCode, AttendanceService $attendanceService)
    {
        $started = microtime(true);

        $store = Store::where('store_code', strtoupper($storeCode))
            ->where('status', 'active')
            ->firstOrFail();

        $validated = $request->validate([
            'qr_token' => ['nullable', 'string', 'max:255'],
            'employee_code' => ['nullable', 'string', 'max:32'],
            'method' => ['required', 'in:qr,manual_fallback'],
            'reason' => ['nullable', 'string', 'max:255'],
        ]);

        try {
            if ($validated['method'] === 'qr') {
                if (empty($validated['qr_token'])) {
                    return response()->json(['ok' => false, 'message' => 'Missing QR token payload.'], 422);
                }
                $result = $attendanceService->recordByQrToken(
                    rawToken: $validated['qr_token'],
                    storeId: $store->id,
                    actorUserId: auth()->id(),
                );
            } else {
                if (empty($validated['employee_code'])) {
                    return response()->json(['ok' => false, 'message' => 'Employee ID is required for manual fallback.'], 422);
                }
                $result = $attendanceService->recordByEmployeeCode(
                    employeeCode: $validated['employee_code'],
                    storeId: $store->id,
                    reason: $validated['reason'] ?? 'Manual kiosk entry',
                    actorUserId: auth()->id(),
                );
            }

            $elapsedMs = round((microtime(true) - $started) * 1000, 1);

            return response()->json([
                'ok' => true,
                'action' => $result['action'],
                'message' => $result['message'],
                'elapsed_ms' => $elapsedMs,
                'employee' => [
                    'code' => $result['employee']->employee_code,
                    'name' => $result['employee']->full_name,
                    'position' => $result['employee']->position,
                ],
                'log' => [
                    'id' => $result['log']->id,
                    'method' => $result['log']->method,
                    'time_in' => $result['log']->time_in?->format('h:i:s A'),
                    'time_out' => $result['log']->time_out?->format('h:i:s A'),
                    'late_mins' => $result['log']->late_mins,
                    'regular_hrs' => (float) $result['log']->regular_hrs,
                    'ot_hrs' => (float) $result['log']->ot_hrs,
                ],
            ]);
        } catch (\Throwable $e) {
            $elapsedMs = round((microtime(true) - $started) * 1000, 1);
            $status = str_contains($e->getMessage(), 'cooldown') ? 429 : 422;

            return response()->json([
                'ok' => false,
                'message' => $e->getMessage(),
                'elapsed_ms' => $elapsedMs,
            ], $status);
        }
    }
}
