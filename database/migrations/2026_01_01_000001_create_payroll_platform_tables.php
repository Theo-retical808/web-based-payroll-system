<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stores', function (Blueprint $table) {
            $table->id();
            $table->string('store_code')->unique();
            $table->string('store_name');
            $table->string('business_type');
            $table->text('address');
            $table->enum('status', ['active', 'suspended'])->default('active');
            $table->timestamps();
        });

        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->string('password');
            $table->enum('role', ['admin', 'client', 'employee'])->default('employee');
            $table->enum('status', ['active', 'inactive'])->default('active');
            $table->rememberToken();
            $table->timestamps();
        });

        Schema::create('store_users', function (Blueprint $table) {
            $table->id();
            $table->foreignId('store_id')->constrained('stores')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->enum('access_level', ['owner', 'manager'])->default('owner');
            $table->timestamp('assigned_at')->useCurrent();
            $table->timestamps();

            $table->unique(['store_id', 'user_id']);
        });

        Schema::create('wage_schemes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('store_id')->constrained('stores')->cascadeOnDelete();
            $table->string('scheme_name');
            $table->enum('pay_basis', ['hourly', 'daily', 'monthly']);
            $table->decimal('base_rate', 10, 2);
            $table->decimal('ot_multiplier', 4, 2)->default(1.25);
            $table->integer('grace_mins')->default(10);
            $table->json('statutory_flags');
            $table->timestamps();
        });

        Schema::create('work_schedules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('store_id')->constrained('stores')->cascadeOnDelete();
            $table->string('shift_name');
            $table->time('time_in');
            $table->time('time_out');
            $table->integer('break_mins')->default(60);
            $table->timestamps();
        });

        Schema::create('employees', function (Blueprint $table) {
            $table->id();
            $table->foreignId('store_id')->constrained('stores')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('wage_scheme_id')->constrained('wage_schemes')->restrictOnDelete();
            $table->foreignId('schedule_id')->constrained('work_schedules')->restrictOnDelete();
            $table->string('employee_code')->unique();
            $table->string('full_name');
            $table->string('position');
            $table->string('qr_token_hash')->unique();
            $table->text('qr_token_encrypted')->nullable();
            $table->string('sss_no')->nullable();
            $table->string('philhealth_no')->nullable();
            $table->string('pagibig_no')->nullable();
            $table->enum('status', ['active', 'archived'])->default('active');
            $table->timestamps();

            $table->index(['store_id', 'status']);
        });

        Schema::create('attendance_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('store_id')->constrained('stores')->cascadeOnDelete();
            $table->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();
            $table->date('log_date');
            $table->dateTime('time_in');
            $table->dateTime('time_out')->nullable();
            $table->enum('method', ['qr', 'manual_fallback'])->default('qr');
            $table->decimal('regular_hrs', 5, 2)->default(0);
            $table->integer('late_mins')->default(0);
            $table->integer('undertime_mins')->default(0);
            $table->decimal('ot_hrs', 5, 2)->default(0);
            $table->boolean('ot_approved')->default(false);
            $table->boolean('is_exception')->default(false);
            $table->string('remarks')->nullable();
            $table->timestamps();

            $table->index(['store_id', 'employee_id', 'log_date']);
            $table->index(['store_id', 'log_date']);
        });

        Schema::create('payroll_periods', function (Blueprint $table) {
            $table->id();
            $table->foreignId('store_id')->constrained('stores')->cascadeOnDelete();
            $table->date('period_start');
            $table->date('period_end');
            $table->enum('cutoff_type', ['weekly', 'semi_monthly', 'monthly'])->default('semi_monthly');
            $table->enum('status', ['draft', 'locked'])->default('draft');
            $table->timestamps();

            $table->unique(['store_id', 'period_start', 'period_end', 'cutoff_type'], 'payroll_periods_store_range_unique');
        });

        Schema::create('payroll_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('store_id')->constrained('stores')->cascadeOnDelete();
            $table->foreignId('payroll_period_id')->constrained('payroll_periods')->cascadeOnDelete();
            $table->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();
            $table->decimal('regular_hrs', 6, 2)->default(0);
            $table->decimal('ot_hrs', 6, 2)->default(0);
            $table->integer('late_mins')->default(0);
            $table->integer('undertime_mins')->default(0);
            $table->decimal('regular_pay', 10, 2)->default(0);
            $table->decimal('ot_pay', 10, 2)->default(0);
            $table->decimal('gross_pay', 10, 2)->default(0);
            $table->decimal('sss_ded', 10, 2)->default(0);
            $table->decimal('philhealth_ded', 10, 2)->default(0);
            $table->decimal('pagibig_ded', 10, 2)->default(0);
            $table->decimal('cash_advance', 10, 2)->default(0);
            $table->decimal('net_pay', 10, 2)->default(0);
            $table->timestamps();

            $table->unique(['payroll_period_id', 'employee_id']);
            $table->index(['store_id', 'payroll_period_id']);
        });

        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('store_id')->nullable()->constrained('stores')->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('action');
            $table->string('target_table');
            $table->unsignedBigInteger('target_id')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->text('details')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['store_id', 'created_at']);
            $table->index(['target_table', 'target_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
        Schema::dropIfExists('payroll_records');
        Schema::dropIfExists('payroll_periods');
        Schema::dropIfExists('attendance_logs');
        Schema::dropIfExists('employees');
        Schema::dropIfExists('work_schedules');
        Schema::dropIfExists('wage_schemes');
        Schema::dropIfExists('store_users');
        Schema::dropIfExists('users');
        Schema::dropIfExists('stores');
    }
};
