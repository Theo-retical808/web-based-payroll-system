<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Payslip {{ $record->employee->employee_code }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; color: #0f172a; font-size: 12px; margin: 24px; }
        .header { border-bottom: 2px solid #0b1f33; padding-bottom: 12px; margin-bottom: 16px; }
        .header table { width: 100%; }
        h1 { font-size: 20px; margin: 0; color: #0b1f33; }
        .muted { color: #64748b; font-size: 11px; }
        .tag { display: inline-block; padding: 3px 8px; border-radius: 4px; background: #ccfbf1; color: #0f766e; font-size: 10px; font-weight: bold; text-transform: uppercase; }
        .grid { width: 100%; border-collapse: collapse; margin-bottom: 16px; }
        .grid td { padding: 4px 6px; vertical-align: top; }
        .box { width: 100%; border-collapse: collapse; margin-bottom: 16px; }
        .box th { background: #f1f5f9; border: 1px solid #cbd5e1; padding: 6px 8px; text-align: left; font-size: 11px; text-transform: uppercase; }
        .box td { border: 1px solid #cbd5e1; padding: 6px 8px; }
        .right { text-align: right; }
        .total-row td { font-weight: bold; background: #f8fafc; }
        .net-box { background: #0b1f33; color: #ffffff; padding: 14px 18px; margin: 18px 0; }
        .net-box table { width: 100%; }
        .net-amount { font-size: 20px; font-weight: bold; text-align: right; }
        .signatures { width: 100%; margin-top: 40px; }
        .signatures td { width: 45%; text-align: center; padding-top: 6px; border-top: 1px solid #94a3b8; font-size: 10px; color: #475569; }
    </style>
</head>
<body>
    <div class="header">
        <table>
            <tr>
                <td>
                    <h1>{{ $record->store->store_name }}</h1>
                    <div class="muted">{{ $record->store->address }}</div>
                    <div class="muted">Store Code: {{ $record->store->store_code }}</div>
                </td>
                <td class="right">
                    <span class="tag">{{ strtoupper($record->payrollPeriod->status) }} PAYSLIP</span>
                    <div style="margin-top:6px;font-weight:bold;">{{ $record->payrollPeriod->label() }}</div>
                    <div class="muted">{{ $record->payrollPeriod->cutoffLabel() }} Cutoff</div>
                </td>
            </tr>
        </table>
    </div>

    <table class="grid">
        <tr>
            <td><strong>Employee:</strong> {{ $record->employee->full_name }}</td>
            <td><strong>Employee ID:</strong> {{ $record->employee->employee_code }}</td>
        </tr>
        <tr>
            <td><strong>Position:</strong> {{ $record->employee->position }}</td>
            <td><strong>Pay Scheme:</strong> {{ $record->employee->wageScheme?->scheme_name }} ({{ ucfirst($record->employee->wageScheme?->pay_basis) }})</td>
        </tr>
        <tr>
            <td><strong>Base Rate:</strong> PHP {{ number_format((float)$record->employee->wageScheme?->base_rate, 2) }}</td>
            <td><strong>Shift:</strong> {{ $record->employee->workSchedule?->shift_name }}</td>
        </tr>
        <tr>
            <td><strong>Regular / OT Hours:</strong> {{ number_format((float)$record->regular_hrs, 2) }}h / {{ number_format((float)$record->ot_hrs, 2) }}h</td>
            <td><strong>Late / Undertime:</strong> {{ $record->late_mins }}m / {{ $record->undertime_mins }}m</td>
        </tr>
    </table>

    <table class="box">
        <thead>
            <tr>
                <th style="width:50%;">Earnings</th>
                <th class="right" style="width:50%;">Amount (PHP)</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>Regular Pay</td>
                <td class="right">{{ number_format((float)$record->regular_pay, 2) }}</td>
            </tr>
            <tr>
                <td>Overtime Pay ({{ number_format((float)$record->employee->wageScheme?->ot_multiplier, 2) }}x)</td>
                <td class="right">{{ number_format((float)$record->ot_pay, 2) }}</td>
            </tr>
            <tr class="total-row">
                <td>Gross Pay</td>
                <td class="right">{{ number_format((float)$record->gross_pay, 2) }}</td>
            </tr>
        </tbody>
    </table>

    <table class="box">
        <thead>
            <tr>
                <th style="width:50%;">Deductions</th>
                <th class="right" style="width:50%;">Amount (PHP)</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>SSS Employee Share</td>
                <td class="right">{{ number_format((float)$record->sss_ded, 2) }}</td>
            </tr>
            <tr>
                <td>PhilHealth Employee Share</td>
                <td class="right">{{ number_format((float)$record->philhealth_ded, 2) }}</td>
            </tr>
            <tr>
                <td>Pag-IBIG Employee Share</td>
                <td class="right">{{ number_format((float)$record->pagibig_ded, 2) }}</td>
            </tr>
            <tr>
                <td>Cash Advance (Vale)</td>
                <td class="right">{{ number_format((float)$record->cash_advance, 2) }}</td>
            </tr>
            <tr class="total-row">
                <td>Total Deductions</td>
                <td class="right">{{ number_format($record->totalDeductions(), 2) }}</td>
            </tr>
        </tbody>
    </table>

    <div class="net-box">
        <table>
            <tr>
                <td style="font-size:12px;text-transform:uppercase;color:#99f6e4;font-weight:bold;">Net Take-Home Pay</td>
                <td class="net-amount">PHP {{ number_format((float)$record->net_pay, 2) }}</td>
            </tr>
        </table>
    </div>

    <table class="signatures">
        <tr>
            <td>Authorized Signature (Store Management)</td>
            <td style="border:none;width:10%;"></td>
            <td>Employee Signature ({{ $record->employee->full_name }})</td>
        </tr>
    </table>

    <p class="muted" style="margin-top:24px;text-align:center;">
        System-generated payslip · Protected under RA 10173 (Data Privacy Act of 2012) · Printed {{ now()->format('Y-m-d H:i') }}
    </p>
</body>
</html>
