@props(['status' => 'default', 'size' => 'md'])

@php
$colors = [
    'Present'         => 'bg-green-100 text-green-800',
    'Active'          => 'bg-green-100 text-green-800',
    'active'          => 'bg-green-100 text-green-800',
    'Approved'        => 'bg-green-100 text-green-800',
    'locked'          => 'bg-green-100 text-green-800',
    'Locked'          => 'bg-green-100 text-green-800',
    'Finalized'       => 'bg-green-100 text-green-800',
    'Late'            => 'bg-amber-100 text-amber-800',
    'Open Session'    => 'bg-sky-100 text-sky-800',
    'draft'           => 'bg-amber-100 text-amber-800',
    'Draft'           => 'bg-amber-100 text-amber-800',
    'suspended'       => 'bg-red-100 text-red-800',
    'Suspended'       => 'bg-red-100 text-red-800',
    'inactive'        => 'bg-gray-100 text-gray-700',
    'Inactive'        => 'bg-gray-100 text-gray-700',
    'archived'        => 'bg-gray-100 text-gray-700',
    'Archived'        => 'bg-gray-100 text-gray-700',
    'Exception'       => 'bg-red-100 text-red-800',
    'Absent'          => 'bg-red-100 text-red-800',
    'qr'              => 'bg-purple-100 text-purple-800',
    'QR'              => 'bg-purple-100 text-purple-800',
    'manual_fallback' => 'bg-orange-100 text-orange-800',
    'Manual'          => 'bg-orange-100 text-orange-800',
    'hourly'          => 'bg-indigo-100 text-indigo-800',
    'daily'           => 'bg-teal-100 text-teal-800',
    'monthly'         => 'bg-slate-200 text-slate-900',
    'admin'           => 'bg-slate-900 text-white',
    'client'          => 'bg-teal-100 text-teal-900',
    'employee'        => 'bg-sky-100 text-sky-900',
    'owner'           => 'bg-teal-700 text-white',
    'manager'         => 'bg-slate-100 text-slate-800',
    'default'         => 'bg-gray-100 text-gray-700',
];
$labels = [
    'manual_fallback' => 'Manual Fallback',
    'qr' => 'QR Scan',
];
$color = $colors[$status] ?? $colors['default'];
$label = $labels[$status] ?? ucfirst($status);
$sizeClass = $size === 'sm' ? 'px-2 py-0.5 text-xs' : 'px-2.5 py-0.5 text-xs';
@endphp

<span {{ $attributes->merge(['class' => "inline-flex items-center font-semibold rounded-full $color $sizeClass"]) }}>
    {{ $label }}
</span>
