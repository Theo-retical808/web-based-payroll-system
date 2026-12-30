<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\WageScheme;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class WageSchemeController extends Controller
{
    public function index()
    {
        $schemes = WageScheme::withCount('employees')
            ->orderBy('pay_basis')
            ->orderBy('scheme_name')
            ->get();

        return view('wage-schemes.index', compact('schemes'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'scheme_name' => ['required', 'string', 'max:120'],
            'pay_basis' => ['required', Rule::in(['hourly', 'daily', 'monthly'])],
            'base_rate' => ['required', 'numeric', 'min:0.01', 'max:999999.99'],
            'ot_multiplier' => ['required', 'numeric', 'min:1.00', 'max:5.00'],
            'grace_mins' => ['required', 'integer', 'min:0', 'max:120'],
            'sss' => ['nullable', 'boolean'],
            'philhealth' => ['nullable', 'boolean'],
            'pagibig' => ['nullable', 'boolean'],
        ]);

        $scheme = WageScheme::create([
            'store_id' => auth()->user()->active_store_id,
            'scheme_name' => $validated['scheme_name'],
            'pay_basis' => $validated['pay_basis'],
            'base_rate' => $validated['base_rate'],
            'ot_multiplier' => $validated['ot_multiplier'],
            'grace_mins' => $validated['grace_mins'],
            'statutory_flags' => [
                'sss' => $request->boolean('sss'),
                'philhealth' => $request->boolean('philhealth'),
                'pagibig' => $request->boolean('pagibig'),
            ],
        ]);

        AuditLog::record(
            action: 'wage_scheme.created',
            targetTable: 'wage_schemes',
            targetId: $scheme->id,
            details: "Created wage scheme '{$scheme->scheme_name}' ({$scheme->pay_basis}).",
        );

        return back()->with('success', "Wage scheme '{$scheme->scheme_name}' created.");
    }

    public function update(Request $request, WageScheme $wageScheme)
    {
        $validated = $request->validate([
            'scheme_name' => ['required', 'string', 'max:120'],
            'pay_basis' => ['required', Rule::in(['hourly', 'daily', 'monthly'])],
            'base_rate' => ['required', 'numeric', 'min:0.01', 'max:999999.99'],
            'ot_multiplier' => ['required', 'numeric', 'min:1.00', 'max:5.00'],
            'grace_mins' => ['required', 'integer', 'min:0', 'max:120'],
        ]);

        $wageScheme->update([
            'scheme_name' => $validated['scheme_name'],
            'pay_basis' => $validated['pay_basis'],
            'base_rate' => $validated['base_rate'],
            'ot_multiplier' => $validated['ot_multiplier'],
            'grace_mins' => $validated['grace_mins'],
            'statutory_flags' => [
                'sss' => $request->boolean('sss'),
                'philhealth' => $request->boolean('philhealth'),
                'pagibig' => $request->boolean('pagibig'),
            ],
        ]);

        AuditLog::record(
            action: 'wage_scheme.updated',
            targetTable: 'wage_schemes',
            targetId: $wageScheme->id,
            details: "Updated wage scheme '{$wageScheme->scheme_name}'.",
        );

        return back()->with('success', "Wage scheme '{$wageScheme->scheme_name}' updated.");
    }

    public function destroy(WageScheme $wageScheme)
    {
        if ($wageScheme->employees()->exists()) {
            return back()->with('error', 'Cannot delete a wage scheme currently assigned to employees.');
        }

        $name = $wageScheme->scheme_name;
        $id = $wageScheme->id;
        $wageScheme->delete();

        AuditLog::record(
            action: 'wage_scheme.deleted',
            targetTable: 'wage_schemes',
            targetId: $id,
            details: "Deleted wage scheme '{$name}'.",
        );

        return back()->with('success', "Wage scheme '{$name}' deleted.");
    }
}
