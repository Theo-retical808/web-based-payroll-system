<?php

use App\Http\Controllers\Admin\AdminAuditController;
use App\Http\Controllers\Admin\AdminDashboardController;
use App\Http\Controllers\Admin\ClientUserController;
use App\Http\Controllers\Admin\StoreController;
use App\Http\Controllers\AttendanceController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EmployeeController;
use App\Http\Controllers\KioskController;
use App\Http\Controllers\PayrollController;
use App\Http\Controllers\Portal\EmployeePortalController;
use App\Http\Controllers\StoreAuditController;
use App\Http\Controllers\StoreSwitcherController;
use App\Http\Controllers\WageSchemeController;
use App\Http\Controllers\WorkScheduleController;
use Illuminate\Support\Facades\Route;

// Public / Authentication
Route::get('/', [AuthController::class, 'splash'])->name('splash');
Route::get('/login', [AuthController::class, 'loginForm'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->name('login.submit');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

// Camera QR Attendance Kiosk (FR-06 & FR-07) — store-isolated endpoint
Route::get('/kiosk/{storeCode}', [KioskController::class, 'show'])->name('kiosk.show');
Route::post('/kiosk/{storeCode}/scan', [KioskController::class, 'scan'])->name('kiosk.scan');

// Tier 1: System Administrator (Platform Level — strictly blocked from store wages/201/payroll per RA 10173 & BR-06)
Route::prefix('admin')->name('admin.')->middleware(['auth', 'role:admin'])->group(function () {
    Route::get('/dashboard', [AdminDashboardController::class, 'index'])->name('dashboard');

    Route::get('/stores', [StoreController::class, 'index'])->name('stores.index');
    Route::post('/stores', [StoreController::class, 'store'])->name('stores.store');
    Route::put('/stores/{store}', [StoreController::class, 'update'])->name('stores.update');
    Route::post('/stores/{store}/toggle', [StoreController::class, 'toggleStatus'])->name('stores.toggle');

    Route::get('/users', [ClientUserController::class, 'index'])->name('users.index');
    Route::post('/users', [ClientUserController::class, 'store'])->name('users.store');
    Route::post('/users/{user}/toggle', [ClientUserController::class, 'toggleStatus'])->name('users.toggle');
    Route::post('/users/{user}/assign-store', [ClientUserController::class, 'assignStore'])->name('users.assign');

    Route::get('/audit', [AdminAuditController::class, 'index'])->name('audit.index');
});

// Tier 2: Client (Store Owner / Manager — strictly scoped to active store_id per BR-05 & BR-06)
Route::middleware(['auth', 'privacy.no_admin', 'role:client'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard.index');
    Route::post('/store/switch', [StoreSwitcherController::class, 'switch'])->name('store.switch');

    // FR-04: Wage Schemes & Shift Templates
    Route::get('/wage-schemes', [WageSchemeController::class, 'index'])->name('wage-schemes.index');
    Route::post('/wage-schemes', [WageSchemeController::class, 'store'])->name('wage-schemes.store');
    Route::put('/wage-schemes/{wageScheme}', [WageSchemeController::class, 'update'])->name('wage-schemes.update');
    Route::delete('/wage-schemes/{wageScheme}', [WageSchemeController::class, 'destroy'])->name('wage-schemes.destroy');

    Route::get('/work-schedules', [WorkScheduleController::class, 'index'])->name('work-schedules.index');
    Route::post('/work-schedules', [WorkScheduleController::class, 'store'])->name('work-schedules.store');
    Route::put('/work-schedules/{workSchedule}', [WorkScheduleController::class, 'update'])->name('work-schedules.update');
    Route::delete('/work-schedules/{workSchedule}', [WorkScheduleController::class, 'destroy'])->name('work-schedules.destroy');

    // FR-05: Employee 201 & QR Badge Management
    Route::get('/employees', [EmployeeController::class, 'index'])->name('employees.index');
    Route::post('/employees', [EmployeeController::class, 'store'])->name('employees.store');
    Route::get('/employees/{employee}', [EmployeeController::class, 'show'])->name('employees.show');
    Route::put('/employees/{employee}', [EmployeeController::class, 'update'])->name('employees.update');
    Route::post('/employees/{employee}/rotate-qr', [EmployeeController::class, 'rotateQr'])->name('employees.rotate-qr');
    Route::post('/employees/{employee}/provision-portal', [EmployeeController::class, 'provisionPortal'])->name('employees.provision-portal');

    // FR-08: Automated DTR & Attendance Management
    Route::get('/attendance/overview', [AttendanceController::class, 'overview'])->name('attendance.overview');
    Route::get('/attendance/records', [AttendanceController::class, 'records'])->name('attendance.records');
    Route::get('/attendance/terminal', [AttendanceController::class, 'terminal'])->name('attendance.terminal');
    Route::get('/attendance/adjustments', [AttendanceController::class, 'adjustments'])->name('attendance.adjustments');
    Route::post('/attendance/scan-exceptions', [AttendanceController::class, 'scanExceptions'])->name('attendance.scan-exceptions');
    Route::post('/attendance/{log}/resolve', [AttendanceController::class, 'resolveException'])->name('attendance.resolve');
    Route::post('/attendance/{log}/approve-ot', [AttendanceController::class, 'approveOt'])->name('attendance.approve-ot');
    Route::post('/attendance/{log}/reject-ot', [AttendanceController::class, 'rejectOt'])->name('attendance.reject-ot');

    // FR-09 & FR-10: Payroll Processing & PDF Payslips
    Route::get('/payroll/overview', [PayrollController::class, 'overview'])->name('payroll.overview');
    Route::get('/payroll/periods', [PayrollController::class, 'periods'])->name('payroll.periods');
    Route::post('/payroll/periods', [PayrollController::class, 'storePeriod'])->name('payroll.periods.store');
    Route::get('/payroll/records/{period}', [PayrollController::class, 'records'])->name('payroll.records');
    Route::post('/payroll/records/{period}/generate', [PayrollController::class, 'generate'])->name('payroll.generate');
    Route::post('/payroll/records/{period}/lock', [PayrollController::class, 'lock'])->name('payroll.lock');
    Route::get('/payroll/payslip/{record}', [PayrollController::class, 'payslip'])->name('payroll.payslip');
    Route::get('/payroll/payslip/{record}/pdf', [PayrollController::class, 'downloadPdf'])->name('payroll.payslip.pdf');

    // Store-scoped Audit Log
    Route::get('/audit', [StoreAuditController::class, 'index'])->name('audit.index');
});

// Tier 3: Employee Self-Service Portal
Route::prefix('portal')->name('portal.')->middleware(['auth', 'privacy.no_admin', 'role:employee'])->group(function () {
    Route::get('/dashboard', [EmployeePortalController::class, 'dashboard'])->name('dashboard');
    Route::get('/attendance', [EmployeePortalController::class, 'attendance'])->name('attendance');
    Route::get('/payslips', [EmployeePortalController::class, 'payslips'])->name('payslips');
    Route::get('/payslips/{record}', [EmployeePortalController::class, 'showPayslip'])->name('payslips.show');
    Route::get('/payslips/{record}/pdf', [EmployeePortalController::class, 'downloadPdf'])->name('payslips.pdf');
});
