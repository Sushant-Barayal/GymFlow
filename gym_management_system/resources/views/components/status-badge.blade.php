@props(['value'])

@php
    $styles = [
        'Active' => 'bg-emerald-500/15 text-emerald-300 ring-1 ring-emerald-500/40',
        'Expiring' => 'bg-amber-500/15 text-amber-300 ring-1 ring-amber-500/40',
        'Expired' => 'bg-rose-500/15 text-rose-300 ring-1 ring-rose-500/40',
        'Pending' => 'bg-yellow-500/15 text-yellow-300 ring-1 ring-yellow-500/40',
        'Approved' => 'bg-emerald-500/15 text-emerald-300 ring-1 ring-emerald-500/40',
        'Rejected' => 'bg-rose-500/15 text-rose-300 ring-1 ring-rose-500/40',
        'Inactive' => 'bg-slate-500/15 text-slate-300 ring-1 ring-slate-500/40',
        'Admin' => 'bg-violet-500/15 text-violet-300 ring-1 ring-violet-500/40',
        'Manager' => 'bg-sky-500/15 text-sky-300 ring-1 ring-sky-500/40',
        'Trainer' => 'bg-emerald-500/15 text-emerald-300 ring-1 ring-emerald-500/40',
        'Receptionist' => 'bg-orange-500/15 text-orange-300 ring-1 ring-orange-500/40',
    ];

    $style = $styles[$value] ?? 'bg-slate-500/15 text-slate-300 ring-1 ring-slate-500/40';
@endphp

<span {{ $attributes->merge(['class' => "inline-flex items-center rounded-full px-2.5 py-1 text-xs font-medium {$style}"]) }}>
    {{ $value }}
</span>
