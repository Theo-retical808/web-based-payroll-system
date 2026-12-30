<?php

namespace Database\Seeders;

use App\Models\AttendanceLog;
use App\Models\AuditLog;
use App\Models\Employee;
use App\Models\PayrollPeriod;
use App\Models\PayrollRecord;
use App\Models\Store;
use App\Models\StoreUser;
use App\Models\User;
use App\Models\WageScheme;
use App\Models\WorkSchedule;
use App\Services\DtrCalculatorService;
use App\Services\PayrollEngineService;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $password = Hash::make('password');

        // 1. Stores (Multi-tenant isolation demo)
        $palmaStore = Store::create([
            'store_code' => 'PGS-001',
            'store_name' => 'Palma General Store',
            'business_type' => 'Retail & General Merchandise',
            'address' => '123 Rizal St., Brgy. Burgos-Padlan, San Carlos City, Pangasinan',
            'status' => 'active',
        ]);

        $rizalStore = Store::create([
            'store_code' => 'RMM-002',
            'store_name' => 'Rizal Mini Mart',
            'business_type' => 'Convenience Store',
            'address' => '88 Perez Blvd., Dagupan City, Pangasinan',
            'status' => 'active',
        ]);

        // 2. Platform Users
        $admin = User::create([
            'name' => 'Platform Admin',
            'email' => 'admin@payroll.local',
            'password' => $password,
            'role' => 'admin',
            'status' => 'active',
        ]);

        $palmaOwner = User::create([
            'name' => 'Elena Palma',
            'email' => 'owner@palma.local',
            'password' => $password,
            'role' => 'client',
            'status' => 'active',
        ]);

        $palmaManager = User::create([
            'name' => 'Marco Palma',
            'email' => 'manager@palma.local',
            'password' => $password,
            'role' => 'client',
            'status' => 'active',
        ]);

        $rizalOwner = User::create([
            'name' => 'Roberto Diaz',
            'email' => 'owner@rizal.local',
            'password' => $password,
            'role' => 'client',
            'status' => 'active',
        ]);

        // 3. Store-User Assignments
        StoreUser::create([
            'store_id' => $palmaStore->id,
            'user_id' => $palmaOwner->id,
            'access_level' => 'owner',
            'assigned_at' => now()->subMonths(6),
        ]);

        StoreUser::create([
            'store_id' => $palmaStore->id,
            'user_id' => $palmaManager->id,
            'access_level' => 'manager',
            'assigned_at' => now()->subMonths(3),
        ]);

        StoreUser::create([
            'store_id' => $rizalStore->id,
            'user_id' => $rizalOwner->id,
            'access_level' => 'owner',
            'assigned_at' => now()->subMonths(2),
        ]);

        // 4. Palma Store Wage Schemes
        $dailyStandard = WageScheme::create([
            'store_id' => $palmaStore->id,
            'scheme_name' => 'Daily Regular Staff',
            'pay_basis' => 'daily',
            'base_rate' => 650.00,
            'ot_multiplier' => 1.25,
            'grace_mins' => 10,
            'statutory_flags' => ['sss' => true, 'philhealth' => true, 'pagibig' => true],
        ]);

        $dailySenior = WageScheme::create([
            'store_id' => $palmaStore->id,
            'scheme_name' => 'Daily Senior / Driver',
            'pay_basis' => 'daily',
            'base_rate' => 700.00,
            'ot_multiplier' => 1.25,
            'grace_mins' => 10,
            'statutory_flags' => ['sss' => true, 'philhealth' => true, 'pagibig' => true],
        ]);

        $hourlyPartTime = WageScheme::create([
            'store_id' => $palmaStore->id,
            'scheme_name' => 'Hourly Part-Time',
            'pay_basis' => 'hourly',
            'base_rate' => 95.00,
            'ot_multiplier' => 1.25,
            'grace_mins' => 15,
            'statutory_flags' => ['sss' => true, 'philhealth' => false, 'pagibig' => true],
        ]);

        $monthlyAdmin = WageScheme::create([
            'store_id' => $palmaStore->id,
            'scheme_name' => 'Monthly Office & Admin',
            'pay_basis' => 'monthly',
            'base_rate' => 25000.00,
            'ot_multiplier' => 1.30,
            'grace_mins' => 10,
            'statutory_flags' => ['sss' => true, 'philhealth' => true, 'pagibig' => true],
        ]);

        $monthlySupervisor = WageScheme::create([
            'store_id' => $palmaStore->id,
            'scheme_name' => 'Monthly Supervisor',
            'pay_basis' => 'monthly',
            'base_rate' => 30000.00,
            'ot_multiplier' => 1.30,
            'grace_mins' => 10,
            'statutory_flags' => ['sss' => true, 'philhealth' => true, 'pagibig' => true],
        ]);

        // 5. Palma Store Work Schedules
        $shiftStandard = WorkSchedule::create([
            'store_id' => $palmaStore->id,
            'shift_name' => 'Standard 8-5',
            'time_in' => '08:00:00',
            'time_out' => '17:00:00',
            'break_mins' => 60,
        ]);

        $shiftMorning = WorkSchedule::create([
            'store_id' => $palmaStore->id,
            'shift_name' => 'Part-Time Morning',
            'time_in' => '08:00:00',
            'time_out' => '12:00:00',
            'break_mins' => 0,
        ]);

        $shiftAfternoon = WorkSchedule::create([
            'store_id' => $palmaStore->id,
            'shift_name' => 'Part-Time Afternoon',
            'time_in' => '13:00:00',
            'time_out' => '17:00:00',
            'break_mins' => 0,
        ]);

        $shiftNight = WorkSchedule::create([
            'store_id' => $palmaStore->id,
            'shift_name' => 'Night Security Shift',
            'time_in' => '22:00:00',
            'time_out' => '06:00:00',
            'break_mins' => 60,
        ]);

        // 6. Palma Store Employees (15 realistic workers, 2 with employee portal logins)
        $mariaUser = User::create([
            'name' => 'Maria Santos',
            'email' => 'maria@palma.local',
            'password' => $password,
            'role' => 'employee',
            'status' => 'active',
        ]);

        $joseUser = User::create([
            'name' => 'Jose Reyes',
            'email' => 'jose@palma.local',
            'password' => $password,
            'role' => 'employee',
            'status' => 'active',
        ]);

        $palmaSeedEmployees = [
            ['EMP-0001', 'Maria Santos', 'Cashier', $dailyStandard, $shiftStandard, $mariaUser->id, 'active', '34-1234567-1', '12-345678901-2', '1210-1234-5678'],
            ['EMP-0002', 'Jose Reyes', 'HR Officer', $monthlyAdmin, $shiftStandard, $joseUser->id, 'active', '34-2345678-2', '12-456789012-3', '1210-2345-6789'],
            ['EMP-0003', 'Ana Cruz', 'Accountant', $monthlyAdmin, $shiftStandard, null, 'active', '34-3456789-3', '12-567890123-4', '1210-3456-7890'],
            ['EMP-0004', 'Pedro Garcia', 'Stock Clerk', $hourlyPartTime, $shiftMorning, null, 'active', '34-4567890-4', '12-678901234-5', '1210-4567-8901'],
            ['EMP-0005', 'Rosa Mendoza', 'Sales Associate', $dailyStandard, $shiftStandard, null, 'active', '34-5678901-5', '12-789012345-6', '1210-5678-9012'],
            ['EMP-0006', 'Luis Torres', 'Delivery Driver', $dailySenior, $shiftStandard, null, 'active', '34-6789012-6', '12-890123456-7', '1210-6789-0123'],
            ['EMP-0007', 'Cita Villanueva', 'Payroll Clerk', $monthlyAdmin, $shiftStandard, null, 'active', '34-7890123-7', '12-901234567-8', '1210-7890-1234'],
            ['EMP-0008', 'Ben Lim', 'Security Guard', $dailyStandard, $shiftNight, null, 'active', '34-8901234-8', '12-012345678-9', '1210-8901-2345'],
            ['EMP-0009', 'Nena Bautista', 'Receptionist', $hourlyPartTime, $shiftAfternoon, null, 'active', '34-9012345-9', '12-112233445-0', '1210-9012-3456'],
            ['EMP-0010', 'Carlo Dela Cruz', 'IT Support', $monthlyAdmin, $shiftStandard, null, 'archived', '34-0123456-0', '12-223344556-1', '1210-0123-4567'],
            ['EMP-0011', 'Henry Garcia', 'Store Supervisor', $monthlySupervisor, $shiftStandard, null, 'active', '34-1122334-1', '12-334455667-2', '1210-1122-3344'],
            ['EMP-0012', 'Lea Mendoza', 'Accounting Assistant', $hourlyPartTime, $shiftAfternoon, null, 'active', '34-2233445-2', '12-445566778-3', '1210-2233-4455'],
            ['EMP-0013', 'Ramon Flores', 'Warehouse Associate', $dailySenior, $shiftStandard, null, 'active', '34-3344556-3', '12-556677889-4', '1210-3344-5566'],
            ['EMP-0014', 'Ivy Castillo', 'Sales Lead', $monthlySupervisor, $shiftStandard, null, 'active', '34-4455667-4', '12-667788990-5', '1210-4455-6677'],
            ['EMP-0015', 'Noah Ramos', 'Delivery Driver', $dailySenior, $shiftStandard, null, 'archived', '34-5566778-5', '12-778899001-6', '1210-5566-7788'],
        ];

        $palmaEmployees = collect();
        foreach ($palmaSeedEmployees as $row) {
            [$code, $name, $position, $scheme, $schedule, $userId, $status, $sss, $phil, $pagibig] = $row;
            $pair = Employee::generateQrTokenPair($code);
            $emp = Employee::create([
                'store_id' => $palmaStore->id,
                'user_id' => $userId,
                'wage_scheme_id' => $scheme->id,
                'schedule_id' => $schedule->id,
                'employee_code' => $code,
                'full_name' => $name,
                'position' => $position,
                'qr_token_hash' => $pair['hash'],
                'qr_token_encrypted' => $pair['raw'],
                'sss_no' => $sss,
                'philhealth_no' => $phil,
                'pagibig_no' => $pagibig,
                'status' => $status,
            ]);
            if ($status === 'active') {
                $palmaEmployees->push($emp);
            }
        }

        // 7. Store 2 (Rizal Mini Mart) — isolated tenant data
        $rizalDaily = WageScheme::create([
            'store_id' => $rizalStore->id,
            'scheme_name' => 'Store Crew Daily',
            'pay_basis' => 'daily',
            'base_rate' => 580.00,
            'ot_multiplier' => 1.25,
            'grace_mins' => 5,
            'statutory_flags' => ['sss' => true, 'philhealth' => true, 'pagibig' => true],
        ]);

        $rizalShift = WorkSchedule::create([
            'store_id' => $rizalStore->id,
            'shift_name' => 'Day Shift 7-4',
            'time_in' => '07:00:00',
            'time_out' => '16:00:00',
            'break_mins' => 60,
        ]);

        $rizalEmpUser = User::create([
            'name' => 'Elena Gomez',
            'email' => 'elena@rizal.local',
            'password' => $password,
            'role' => 'employee',
            'status' => 'active',
        ]);

        $rizalEmployees = collect();
        foreach ([
            ['RMM-0001', 'Elena Gomez', 'Head Cashier', $rizalEmpUser->id],
            ['RMM-0002', 'Danilo Aquino', 'Store Clerk', null],
            ['RMM-0003', 'Tessa Navarro', 'Inventory Assistant', null],
        ] as [$code, $name, $pos, $uid]) {
            $pair = Employee::generateQrTokenPair($code);
            $rizalEmployees->push(Employee::create([
                'store_id' => $rizalStore->id,
                'user_id' => $uid,
                'wage_scheme_id' => $rizalDaily->id,
                'schedule_id' => $rizalShift->id,
                'employee_code' => $code,
                'full_name' => $name,
                'position' => $pos,
                'qr_token_hash' => $pair['hash'],
                'qr_token_encrypted' => $pair['raw'],
                'sss_no' => '34-9988776-'.substr($code, -1),
                'philhealth_no' => '12-998877665-'.substr($code, -1),
                'pagibig_no' => '1210-9988-776'.substr($code, -1),
                'status' => 'active',
            ]));
        }

        // 8. Seed Realistic Attendance Logs (2 semi-monthly windows ending today/recently)
        $calculator = app(DtrCalculatorService::class);
        $payrollEngine = app(PayrollEngineService::class);

        $today = Carbon::today();
        // Locked period: previous month 1-15
        $lockedStart = $today->copy()->subMonthNoOverflow()->startOfMonth();
        $lockedEnd = $lockedStart->copy()->addDays(14);
        // Draft period: previous month 16 - end of month
        $draftStart = $lockedEnd->copy()->addDay();
        $draftEnd = $draftStart->copy()->endOfMonth();

        $this->seedLogsForRange($palmaEmployees, $lockedStart, $lockedEnd, $calculator, false);
        $this->seedLogsForRange($palmaEmployees, $draftStart, $draftEnd, $calculator, true);
        // Also seed recent days so dashboard charts are lively
        $recentStart = $today->copy()->subDays(10);
        if ($recentStart->greaterThan($draftEnd)) {
            $this->seedLogsForRange($palmaEmployees, $recentStart, $today->copy()->subDay(), $calculator, false);
        }

        $this->seedLogsForRange($rizalEmployees, $lockedStart, $lockedEnd, $calculator, false);
        $this->seedLogsForRange($rizalEmployees, $draftStart, $draftEnd, $calculator, false);

        // 9. Payroll Periods & Computed Records via PayrollEngineService
        $lockedPeriod = PayrollPeriod::create([
            'store_id' => $palmaStore->id,
            'period_start' => $lockedStart->toDateString(),
            'period_end' => $lockedEnd->toDateString(),
            'cutoff_type' => 'semi_monthly',
            'status' => 'draft',
        ]);
        $payrollEngine->generate($lockedPeriod);
        // Add a realistic vale deduction before locking
        $mariaLocked = PayrollRecord::where('payroll_period_id', $lockedPeriod->id)
            ->where('employee_id', $palmaEmployees->first()->id)
            ->first();
        if ($mariaLocked) {
            $payrollEngine->updateCashAdvance($mariaLocked, 500.00);
        }
        $payrollEngine->lockPeriod($lockedPeriod);

        $draftPeriod = PayrollPeriod::create([
            'store_id' => $palmaStore->id,
            'period_start' => $draftStart->toDateString(),
            'period_end' => $draftEnd->toDateString(),
            'cutoff_type' => 'semi_monthly',
            'status' => 'draft',
        ]);
        $payrollEngine->generate($draftPeriod);
        $driverDraft = PayrollRecord::where('payroll_period_id', $draftPeriod->id)
            ->whereHas('employee', fn ($q) => $q->where('employee_code', 'EMP-0006'))
            ->first();
        if ($driverDraft) {
            $payrollEngine->updateCashAdvance($driverDraft, 1000.00);
        }

        $rizalPeriod = PayrollPeriod::create([
            'store_id' => $rizalStore->id,
            'period_start' => $lockedStart->toDateString(),
            'period_end' => $lockedEnd->toDateString(),
            'cutoff_type' => 'semi_monthly',
            'status' => 'draft',
        ]);
        $payrollEngine->generate($rizalPeriod);

        // 10. Seed Platform Audit Logs
        AuditLog::record('store.registered', 'stores', $palmaStore->id, null, 'Registered tenant PGS-001 (Palma General Store).', $admin->id);
        AuditLog::record('store.registered', 'stores', $rizalStore->id, null, 'Registered tenant RMM-002 (Rizal Mini Mart).', $admin->id);
        AuditLog::record('user.provisioned', 'store_users', $palmaOwner->id, $palmaStore->id, 'Assigned Elena Palma as Owner of Palma General Store.', $admin->id);
        AuditLog::record('user.provisioned', 'store_users', $rizalOwner->id, $rizalStore->id, 'Assigned Roberto Diaz as Owner of Rizal Mini Mart.', $admin->id);
    }

    private function seedLogsForRange($employees, Carbon $start, Carbon $end, DtrCalculatorService $calculator, bool $includeOneException): void
    {
        $exceptionPlaced = false;

        foreach ($employees as $idx => $employee) {
            $schedule = $employee->workSchedule;
            $scheme = $employee->wageScheme;
            $cursor = $start->copy();

            while ($cursor->lessThanOrEqualTo($end)) {
                // Skip Sundays
                if ($cursor->isSunday()) {
                    $cursor->addDay();

                    continue;
                }

                // Build scheduled start/end
                [$inH, $inM] = array_map('intval', explode(':', $schedule->time_in));
                [$outH, $outM] = array_map('intval', explode(':', $schedule->time_out));

                $schedIn = $cursor->copy()->setTime($inH, $inM, 0);
                $schedOut = $cursor->copy()->setTime($outH, $outM, 0);
                if ($schedOut->lessThanOrEqualTo($schedIn)) {
                    $schedOut->addDay();
                }

                // deterministic realistic variation
                $seed = ($idx * 17 + $cursor->dayOfYear) % 10;
                $lateOffset = match ($seed) {
                    2 => 18,
                    7 => 25,
                    default => 0,
                };
                $otOffset = match ($seed) {
                    4 => 60,
                    9 => 120,
                    default => 0,
                };

                // Place one unclosed exception session for BR-02 demonstration
                if ($includeOneException && ! $exceptionPlaced && $idx === 4 && $cursor->diffInDays($end) === 1) {
                    $exceptionPlaced = true;
                    AttendanceLog::create([
                        'store_id' => $employee->store_id,
                        'employee_id' => $employee->id,
                        'log_date' => $cursor->toDateString(),
                        'time_in' => $schedIn->copy()->addMinutes(3),
                        'time_out' => null,
                        'method' => 'qr',
                        'regular_hrs' => 0,
                        'late_mins' => 0,
                        'undertime_mins' => 0,
                        'ot_hrs' => 0,
                        'ot_approved' => false,
                        'is_exception' => true,
                        'remarks' => 'Unclosed Time In session — manual review required (BR-02)',
                    ]);
                    $cursor->addDay();

                    continue;
                }

                $actualIn = $schedIn->copy()->addMinutes($lateOffset);
                $actualOut = $schedOut->copy()->addMinutes($otOffset);

                $metrics = $calculator->calculate($actualIn, $actualOut, $schedule, $scheme, $cursor);
                $method = ($seed === 5) ? 'manual_fallback' : 'qr';

                AttendanceLog::create([
                    'store_id' => $employee->store_id,
                    'employee_id' => $employee->id,
                    'log_date' => $cursor->toDateString(),
                    'time_in' => $actualIn,
                    'time_out' => $actualOut,
                    'method' => $method,
                    'regular_hrs' => $metrics['regular_hrs'],
                    'late_mins' => $metrics['late_mins'],
                    'undertime_mins' => $metrics['undertime_mins'],
                    'ot_hrs' => $metrics['ot_hrs'],
                    'ot_approved' => $metrics['ot_hrs'] > 0 && ($seed === 9),
                    'is_exception' => false,
                    'remarks' => $method === 'manual_fallback' ? 'Badge left at home (manual entry).' : null,
                ]);

                $cursor->addDay();
            }
        }
    }
}
