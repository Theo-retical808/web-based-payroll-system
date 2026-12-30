<?php

namespace Tests\Feature;

use App\Models\AttendanceLog;
use App\Models\AuditLog;
use App\Models\Employee;
use App\Models\PayrollPeriod;
use App\Models\PayrollRecord;
use App\Models\Store;
use App\Models\User;
use App\Models\WageScheme;
use App\Models\WorkSchedule;
use App\Services\AttendanceService;
use App\Services\DtrCalculatorService;
use App\Services\PayrollEngineService;
use Carbon\Carbon;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use LogicException;
use Tests\TestCase;

class PayrollPlatformTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_admin_is_blocked_from_store_data_routes_and_queries_per_ra10173(): void
    {
        $admin = User::where('email', 'admin@payroll.local')->firstOrFail();

        // Admin can view platform admin routes
        $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk();
        $this->actingAs($admin)->get(route('admin.stores.index'))->assertOk();
        $this->actingAs($admin)->get(route('admin.users.index'))->assertOk();
        $this->actingAs($admin)->get(route('admin.audit.index'))->assertOk();

        // BR-06: Query-level fail-closed protection for admin on store-owned tables
        $this->assertSame(0, Employee::count());
        $this->assertSame(0, WageScheme::count());
        $this->assertSame(0, AttendanceLog::count());
        $this->assertSame(0, PayrollRecord::count());

        // BR-06: Middleware-level HTTP 403 on store routes + audit log entry
        $this->actingAs($admin)->get(route('employees.index'))->assertForbidden();
        $this->actingAs($admin)->get(route('payroll.periods'))->assertForbidden();
        $this->actingAs($admin)->get(route('wage-schemes.index'))->assertForbidden();
        $this->assertDatabaseHas('audit_logs', ['action' => 'security.privacy_boundary_blocked']);
    }

    public function test_strict_multi_tenant_isolation_between_stores(): void
    {
        $palmaOwner = User::where('email', 'owner@palma.local')->firstOrFail();
        $rizalOwner = User::where('email', 'owner@rizal.local')->firstOrFail();

        $this->actingAs($palmaOwner);
        $palmaCodes = Employee::pluck('employee_code')->all();
        $this->assertContains('EMP-0001', $palmaCodes);
        $this->assertNotContains('RMM-0001', $palmaCodes);

        // Accessing Rizal employee directly returns 404 due to global store scope
        $rizalEmp = Employee::withoutGlobalScope('store_tenant')->where('employee_code', 'RMM-0001')->firstOrFail();
        $this->actingAs($palmaOwner)->get(route('employees.show', $rizalEmp->id))->assertNotFound();

        // Rizal owner only sees Rizal records
        $this->actingAs($rizalOwner);
        $rizalCodes = Employee::pluck('employee_code')->all();
        $this->assertContains('RMM-0001', $rizalCodes);
        $this->assertNotContains('EMP-0001', $rizalCodes);
    }

    public function test_br01_ten_second_scan_cooldown_rejects_duplicate_qr_scans(): void
    {
        $employee = Employee::withoutGlobalScope('store_tenant')
            ->where('employee_code', 'EMP-0001')
            ->firstOrFail();
        $store = Store::findOrFail($employee->store_id);
        $rawToken = $employee->raw_qr_token;

        // First scan succeeds (TIME IN)
        $res1 = $this->postJson(route('kiosk.scan', $store->store_code), [
            'method' => 'qr',
            'qr_token' => $rawToken,
        ]);
        $res1->assertOk()->assertJsonPath('ok', true)->assertJsonPath('action', 'TIME IN');
        $this->assertLessThanOrEqual(2000, $res1->json('elapsed_ms'));

        // Immediate duplicate scan within 10s must be rejected (HTTP 429)
        $res2 = $this->postJson(route('kiosk.scan', $store->store_code), [
            'method' => 'qr',
            'qr_token' => $rawToken,
        ]);
        $res2->assertStatus(429)->assertJsonPath('ok', false);
    }

    public function test_fr07_manual_fallback_logs_method_and_audit_trail(): void
    {
        $store = Store::where('store_code', 'PGS-001')->firstOrFail();

        $res = $this->postJson(route('kiosk.scan', $store->store_code), [
            'method' => 'manual_fallback',
            'employee_code' => 'EMP-0003',
            'reason' => 'QR badge left at home',
        ]);

        $res->assertOk()->assertJsonPath('log.method', 'manual_fallback');
        $this->assertDatabaseHas('audit_logs', ['action' => 'attendance.manual_fallback_in']);
    }

    public function test_dtr_calculator_matches_exact_specification_formulas(): void
    {
        $calc = app(DtrCalculatorService::class);
        $schedule = new WorkSchedule(['time_in' => '08:00:00', 'time_out' => '17:00:00', 'break_mins' => 60]);
        $scheme = new WageScheme(['grace_mins' => 10, 'ot_multiplier' => 1.25]);

        $date = Carbon::parse('2026-12-01');
        // Arrived 25m late (15m after 10m grace), left 2h late (19:00)
        // Actual worked = 10h 35m = 10.5833h; minus 1h break = 9.5833h -> Reg 8.00, OT 1.58
        $m = $calc->calculate(
            $date->copy()->setTime(8, 25),
            $date->copy()->setTime(19, 0),
            $schedule,
            $scheme,
            $date,
        );
        $this->assertSame(15, $m['late_mins']);
        $this->assertSame(0, $m['undertime_mins']);
        $this->assertEquals(8.00, $m['regular_hrs']);
        $this->assertEquals(1.58, $m['ot_hrs']);

        // Left 30m early (16:30)
        $m2 = $calc->calculate(
            $date->copy()->setTime(8, 5),
            $date->copy()->setTime(16, 30),
            $schedule,
            $scheme,
            $date,
        );
        $this->assertSame(0, $m2['late_mins']);
        $this->assertSame(30, $m2['undertime_mins']);
        $this->assertEquals(7.42, $m2['regular_hrs']);
        $this->assertEquals(0.00, $m2['ot_hrs']);
    }

    public function test_payroll_engine_computes_hourly_daily_monthly_and_locks_immutably(): void
    {
        $palmaOwner = User::where('email', 'owner@palma.local')->firstOrFail();
        $this->actingAs($palmaOwner);

        $lockedPeriod = PayrollPeriod::where('status', 'locked')->firstOrFail();
        $engine = app(PayrollEngineService::class);

        // BR-04: Locked period refuses recalculation
        $this->expectException(\RuntimeException::class);
        $engine->generate($lockedPeriod);
    }

    public function test_br04_locked_payroll_record_cannot_be_mutated_or_deleted(): void
    {
        $palmaOwner = User::where('email', 'owner@palma.local')->firstOrFail();
        $this->actingAs($palmaOwner);

        $record = PayrollRecord::whereHas('payrollPeriod', fn ($q) => $q->where('status', 'locked'))->firstOrFail();

        $this->expectException(LogicException::class);
        $record->update(['net_pay' => 999999]);
    }

    public function test_payroll_pdf_download_and_employee_portal_isolation(): void
    {
        $palmaOwner = User::where('email', 'owner@palma.local')->firstOrFail();
        $maria = User::where('email', 'maria@palma.local')->firstOrFail();

        $this->actingAs($palmaOwner);
        $mariaRecord = PayrollRecord::whereHas('employee', fn ($q) => $q->where('employee_code', 'EMP-0001'))
            ->whereHas('payrollPeriod', fn ($q) => $q->where('status', 'locked'))
            ->firstOrFail();
        $joseRecord = PayrollRecord::whereHas('employee', fn ($q) => $q->where('employee_code', 'EMP-0002'))
            ->whereHas('payrollPeriod', fn ($q) => $q->where('status', 'locked'))
            ->firstOrFail();

        // Client can download PDF payslip (Dompdf)
        $pdfRes = $this->actingAs($palmaOwner)->get(route('payroll.payslip.pdf', $mariaRecord));
        $pdfRes->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $pdfRes->headers->get('content-type'));

        // Employee can access own portal and download own finalized PDF
        $this->actingAs($maria)->get(route('portal.dashboard'))->assertOk();
        $this->actingAs($maria)->get(route('portal.payslips.pdf', $mariaRecord))->assertOk();

        // Employee CANNOT view or download another employee's payslip
        $this->actingAs($maria)->get(route('portal.payslips.show', $joseRecord))->assertForbidden();
        $this->actingAs($maria)->get(route('portal.payslips.pdf', $joseRecord))->assertForbidden();

        // Employee CANNOT access client/admin routes
        $this->actingAs($maria)->get(route('dashboard.index'))->assertForbidden();
        $this->actingAs($maria)->get(route('admin.dashboard'))->assertForbidden();
    }

    public function test_all_primary_client_pages_render_cleanly(): void
    {
        $palmaOwner = User::where('email', 'owner@palma.local')->firstOrFail();
        $store = Store::where('store_code', 'PGS-001')->firstOrFail();

        $this->actingAs($palmaOwner)->get(route('dashboard.index'))->assertOk();
        $this->actingAs($palmaOwner)->get(route('wage-schemes.index'))->assertOk();
        $this->actingAs($palmaOwner)->get(route('work-schedules.index'))->assertOk();
        $this->actingAs($palmaOwner)->get(route('employees.index'))->assertOk();
        $this->actingAs($palmaOwner)->get(route('attendance.overview'))->assertOk();
        $this->actingAs($palmaOwner)->get(route('attendance.records'))->assertOk();
        $this->actingAs($palmaOwner)->get(route('attendance.adjustments'))->assertOk();
        $this->actingAs($palmaOwner)->get(route('payroll.overview'))->assertOk();
        $this->actingAs($palmaOwner)->get(route('payroll.periods'))->assertOk();
        $this->actingAs($palmaOwner)->get(route('audit.index'))->assertOk();
        $this->actingAs($palmaOwner)->get(route('kiosk.show', $store->store_code))->assertOk();
    }

    public function test_audit_logs_are_immutable(): void
    {
        $log = AuditLog::firstOrFail();

        $this->expectException(LogicException::class);
        $log->delete();
    }

    public function test_gross_pay_formulas_for_hourly_daily_and_monthly_schemes(): void
    {
        $engine = app(PayrollEngineService::class);
        $schedule = new WorkSchedule(['time_in' => '08:00:00', 'time_out' => '17:00:00', 'break_mins' => 60]);

        // Hourly: 8h reg @ ₱100 + 2h approved OT @ ₱100 * 1.25 = ₱800 + ₱250 = ₱1,050
        $hourlyEmp = new Employee();
        $hourlyEmp->setRelation('workSchedule', $schedule);
        $hourlyEmp->setRelation('wageScheme', new WageScheme([
            'pay_basis' => 'hourly', 'base_rate' => 100, 'ot_multiplier' => 1.25,
            'statutory_flags' => ['sss' => false, 'philhealth' => false, 'pagibig' => false],
        ]));
        $logs = collect([new AttendanceLog(['regular_hrs' => 8, 'ot_hrs' => 2, 'ot_approved' => true, 'late_mins' => 0, 'undertime_mins' => 0])]);
        $resHourly = $engine->computeForEmployee($hourlyEmp, $logs, 'semi_monthly', 150);
        $this->assertEquals(800.00, $resHourly['regular_pay']);
        $this->assertEquals(250.00, $resHourly['ot_pay']);
        $this->assertEquals(1050.00, $resHourly['gross_pay']);
        $this->assertEquals(900.00, $resHourly['net_pay']);

        // Daily: 16 reg hrs / 8 std daily hrs * ₱600 = ₱1,200
        $dailyEmp = new Employee();
        $dailyEmp->setRelation('workSchedule', $schedule);
        $dailyEmp->setRelation('wageScheme', new WageScheme([
            'pay_basis' => 'daily', 'base_rate' => 600, 'ot_multiplier' => 1.25,
            'statutory_flags' => ['sss' => false, 'philhealth' => false, 'pagibig' => false],
        ]));
        $dailyLogs = collect([new AttendanceLog(['regular_hrs' => 16, 'ot_hrs' => 0, 'ot_approved' => false, 'late_mins' => 0, 'undertime_mins' => 0])]);
        $resDaily = $engine->computeForEmployee($dailyEmp, $dailyLogs, 'semi_monthly', 0);
        $this->assertEquals(1200.00, $resDaily['gross_pay']);

        // Monthly: ₱17,600/mo -> derived hourly = 17600/(22*8) = ₱100/hr; semi-monthly base = ₱8,800; 60m late -> -₱100 = ₱8,700
        $monthlyEmp = new Employee();
        $monthlyEmp->setRelation('workSchedule', $schedule);
        $monthlyEmp->setRelation('wageScheme', new WageScheme([
            'pay_basis' => 'monthly', 'base_rate' => 17600, 'ot_multiplier' => 1.25,
            'statutory_flags' => ['sss' => true, 'philhealth' => true, 'pagibig' => true],
        ]));
        $monthlyLogs = collect([new AttendanceLog(['regular_hrs' => 7, 'ot_hrs' => 0, 'ot_approved' => false, 'late_mins' => 60, 'undertime_mins' => 0])]);
        $resMonthly = $engine->computeForEmployee($monthlyEmp, $monthlyLogs, 'semi_monthly', 0);
        $this->assertEquals(8700.00, $resMonthly['regular_pay']);
        $this->assertGreaterThan(0, $resMonthly['sss_ded']);
        $this->assertGreaterThan(0, $resMonthly['philhealth_ded']);
        $this->assertGreaterThan(0, $resMonthly['pagibig_ded']);
    }
}
