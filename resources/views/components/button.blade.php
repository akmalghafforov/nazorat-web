@props(['href' => null, 'variant' => 'primary'])
@php
    $classes = match ($variant) {
        'primary' => 'bg-sky-700 text-white hover:bg-sky-800',
        'danger' => 'bg-red-600 text-white hover:bg-red-700',
        'warning' => 'border border-amber-300 bg-amber-50 text-amber-900 hover:bg-amber-100',
        default => 'border border-slate-300 bg-white text-slate-700 hover:bg-slate-50',
    };
    $classes = 'inline-flex items-center justify-center gap-1 rounded-md px-4 py-2 text-sm font-medium shadow-sm focus:outline-none focus-visible:ring-2 focus-visible:ring-sky-500 focus-visible:ring-offset-1 disabled:cursor-not-allowed disabled:opacity-60 '.$classes;
@endphp
@if ($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $classes]) }}>{{ $slot }}</a>
@else
    <button {{ $attributes->merge(['class' => $classes, 'type' => 'submit']) }}>{{ $slot }}</button>
@endif
