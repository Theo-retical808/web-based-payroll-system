<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Employee;
use App\Models\User;
use App\Models\WageScheme;
use App\Models\WorkSchedule;
use App\Services\QrCodeService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class EmployeeController extends Controller
{
    public function index(Request $request)
    {
        $wageSchemes = WageScheme::orderBy('scheme_name')->get();
        $schedules = WorkSchedule::orderBy('shift_name')->get();

        return view('employees.index', compact('wageSchemes', 'schedules'));
    }

    public function store(Request $request)
    {
        $storeId = auth()->user()->active_store_id;

        $validated = $request->validate([
            'employee_code' => ['required', 'string', 'max:32', 'alpha_dash', 'unique:employees,employee_code'],
            'full_name' => ['required', 'string', 'max:150'],
            'position' => ['required', 'string', 'max:120'],
            'wage_scheme_id' => [
                'required',
                Rule::exists('wage_schemes', 'id')->where(fn ($q) => $q->where('store_id', $storeId)),
            ],
            'schedule_id' => [
                'required',
                Rule::exists('work_schedules', 'id')->where(fn ($q) => $q->where('store_id', $storeId)),
            ],
            'sss_no' => ['nullable', 'string', 'max:50'],
            'philhealth_no' => ['nullable', 'string', 'max:50'],
            'pagibig_no' => ['nullable', 'string', 'max:50'],
            'create_portal_login' => ['nullable', 'boolean'],
            'portal_email' => ['nullable', 'required_if:create_portal_login,1', 'email', 'unique:users,email'],
            'portal_password' => ['nullable', 'required_if:create_portal_login,1', 'string', 'min:8'],
        ]);

        $employee = DB::transaction(function () use ($validated, $storeId, $request) {
            $userId = null;
            if ($request->boolean('create_portal_login')) {
                $user = User::create([
                    'name' => $validated['full_name'],
                    'email' => $validated['portal_email'],
                    'password' => Hash::make($validated['portal_password']),
                    'role' => 'employee',
                    'status' => 'active',
                ]);
                $userId = $user->id;
            }

            $code = strtoupper($validated['employee_code']);
            $pair = Employee::generateQrTokenPair($code);

            $emp = Employee::create([
                'store_id' => $storeId,
                'user_id' => $userId,
                'wage_scheme_id' => $validated['wage_scheme_id'],
                'schedule_id' => $validated['schedule_id'],
                'employee_code' => $code,
                'full_name' => $validated['full_name'],
                'position' => $validated['position'],
                'qr_token_hash' => $pair['hash'],
                'qr_token_encrypted' => $pair['raw'],
                'sss_no' => $validated['sss_no'] ?? null,
                'philhealth_no' => $validated['philhealth_no'] ?? null,
                'pagibig_no' => $validated['pagibig_no'] ?? null,
                'status' => 'active',
            ]);

            AuditLog::record(
                action: 'employee.created',
                targetTable: 'employees',
                targetId: $emp->id,
                details: "Created employee 201 record {$emp->employee_code} ({$emp->full_name}) with encrypted QR badge.",
            );

            return $emp;
        });

        return redirect()->route('employees.show', $employee)
            ->with('success', "Employee {$employee->full_name} added with encrypted QR badge.");
    }

    public function show(Employee $employee, QrCodeService $qrCode)
    {
        $employee->load(['wageScheme', 'workSchedule', 'user:id,email,status']);
        $wageSchemes = WageScheme::orderBy('scheme_name')->get();
        $schedules = WorkSchedule::orderBy('shift_name')->get();

        $rawToken = $employee->raw_qr_token;
        if (! $rawToken) {
            $rawToken = $employee->rotateQrToken();
        }
        $qrSvg = $qrCode->svg($rawToken, 220);

        $recentLogs = $employee->attendanceLogs()
            ->latest('log_date')
            ->latest('time_in')
            ->take(20)
            ->get();

        $payrollRecords = $employee->payrollRecords()
            ->with('payrollPeriod')
            ->latest()
            ->take(10)
            ->get();

        return view('employees.show', compact(
            'employee',
            'wageSchemes',
            'schedules',
            'qrSvg',
            'rawToken',
            'recentLogs',
            'payrollRecords',
        ));
    }

    public function update(Request $request, Employee $employee)
    {
        $storeId = auth()->user()->active_store_id;

        $validated = $request->validate([
            'full_name' => ['required', 'string', 'max:150'],
            'position' => ['required', 'string', 'max:120'],
            'wage_scheme_id' => [
                'required',
                Rule::exists('wage_schemes', 'id')->where(fn ($q) => $q->where('store_id', $storeId)),
            ],
            'schedule_id' => [
                'required',
                Rule::exists('work_schedules', 'id')->where(fn ($q) => $q->where('store_id', $storeId)),
            ],
            'sss_no' => ['nullable', 'string', 'max:50'],
            'philhealth_no' => ['nullable', 'string', 'max:50'],
            'pagibig_no' => ['nullable', 'string', 'max:50'],
            'status' => ['required', Rule::in(['active', 'archived'])],
        ]);

        $employee->update($validated);

        AuditLog::record(
            action: 'employee.updated',
            targetTable: 'employees',
            targetId: $employee->id,
            details: "Updated employee 201 record {$employee->employee_code} ({$employee->full_name}).",
        );

        return back()->with('success', 'Employee record updated.');
    }

    public function rotateQr(Employee $employee)
    {
        $employee->rotateQrToken();

        AuditLog::record(
            action: 'employee.qr_rotated',
            targetTable: 'employees',
            targetId: $employee->id,
            details: "Regenerated encrypted QR token for {$employee->employee_code}. Previous badge invalidated.",
        );

        return back()->with('success', 'New QR badge generated. Previous QR token is now invalid.');
    }

    public function provisionPortal(Request $request, Employee $employee)
    {
        if ($employee->user_id) {
            return back()->with('error', 'This employee already has a self-service portal login.');
        }

        $validated = $request->validate([
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8'],
        ]);

        DB::transaction(function () use ($employee, $validated) {
            $user = User::create([
                'name' => $employee->full_name,
                'email' => $validated['email'],
                'password' => Hash::make($validated['password']),
                'role' => 'employee',
                'status' => 'active',
            ]);

            $employee->update(['user_id' => $user->id]);

            AuditLog::record(
                action: 'employee.portal_provisioned',
                targetTable: 'users',
                targetId: $user->id,
                details: "Provisioned self-service login ({$user->email}) for {$employee->employee_code}.",
            );
        });

        return back()->with('success', 'Employee self-service portal account created.');
    }
}
