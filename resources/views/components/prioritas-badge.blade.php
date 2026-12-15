@props(['prioritas'])
@php
    $warna = [
        'Rendah' => 'bg-slate-50 text-slate-600 ring-slate-200',
        'Sedang' => 'bg-amber-50 text-amber-700 ring-amber-200',
        'Tinggi' => 'bg-rose-50 text-rose-700 ring-rose-200',
    ][$prioritas] ?? 'bg-slate-50 text-slate-700 ring-slate-200';
@endphp
<span {{ $attributes->merge(['class' => 'inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold ring-1 ring-inset ' . $warna]) }}>Prioritas {{ $prioritas }}</span>
