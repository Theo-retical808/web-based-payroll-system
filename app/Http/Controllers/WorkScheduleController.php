<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\WorkSchedule;
use Illuminate\Http\Request;

class WorkScheduleController extends Controller
{
    public function index()
    {
        $schedules = WorkSchedule::withCount('employees')
            ->orderBy('shift_name')
            ->get();

        return view('work-schedules.index', compact('schedules'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'shift_name' => ['required', 'string', 'max:120'],
            'time_in' => ['required', 'date_format:H:i'],
            'time_out' => ['required', 'date_format:H:i'],
            'break_mins' => ['required', 'integer', 'min:0', 'max:240'],
        ]);

        $schedule = WorkSchedule::create([
            'store_id' => auth()->user()->active_store_id,
            'shift_name' => $validated['shift_name'],
            'time_in' => $validated['time_in'].':00',
            'time_out' => $validated['time_out'].':00',
            'break_mins' => $validated['break_mins'],
        ]);

        AuditLog::record(
            action: 'work_schedule.created',
            targetTable: 'work_schedules',
            targetId: $schedule->id,
            details: "Created shift template '{$schedule->shift_name}'.",
        );

        return back()->with('success', "Shift '{$schedule->shift_name}' created.");
    }

    public function update(Request $request, WorkSchedule $workSchedule)
    {
        $validated = $request->validate([
            'shift_name' => ['required', 'string', 'max:120'],
            'time_in' => ['required', 'date_format:H:i'],
            'time_out' => ['required', 'date_format:H:i'],
            'break_mins' => ['required', 'integer', 'min:0', 'max:240'],
        ]);

        $workSchedule->update([
            'shift_name' => $validated['shift_name'],
            'time_in' => $validated['time_in'].':00',
            'time_out' => $validated['time_out'].':00',
            'break_mins' => $validated['break_mins'],
        ]);

        AuditLog::record(
            action: 'work_schedule.updated',
            targetTable: 'work_schedules',
            targetId: $workSchedule->id,
            details: "Updated shift template '{$workSchedule->shift_name}'.",
        );

        return back()->with('success', "Shift '{$workSchedule->shift_name}' updated.");
    }

    public function destroy(WorkSchedule $workSchedule)
    {
        if ($workSchedule->employees()->exists()) {
            return back()->with('error', 'Cannot delete a shift currently assigned to employees.');
        }

        $name = $workSchedule->shift_name;
        $id = $workSchedule->id;
        $workSchedule->delete();

        AuditLog::record(
            action: 'work_schedule.deleted',
            targetTable: 'work_schedules',
            targetId: $id,
            details: "Deleted shift template '{$name}'.",
        );

        return back()->with('success', "Shift '{$name}' deleted.");
    }
}
