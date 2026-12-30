@extends('layouts.app')
@section('title', 'Payroll Sheet')
@section('page-title', 'Payroll Sheet · '.$period->label())

@section('content')
<div class="space-y-5">
    <div class="flex items-center justify-between">
        <a href="{{ route('payroll.periods') }}" class="text-sm font-semibold text-teal-700 hover:underline">← Back to Payroll Periods</a>
        <div class="flex items-center gap-2">
            <span class="text-xs font-semibold text-slate-500">{{ $period->cutoffLabel() }}</span>
            <x-badge :status="$period->status" />
        </div>
    </div>

    <livewire:payroll-sheet :period="$period" />
</div>
@endsection
