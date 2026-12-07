@props(['href' => null, 'variant' => 'primary'])
@php
    $classes = match ($variant) {
        'primary' => 'bg-sky-700 text-white hover:bg-sky-800',
        'danger' => 'bg-red-600 text-white hover:bg-red-700',
        default => 'border border-slate-300 bg-white text-slate-700 hover:bg-slate-50',
    };
    $classes = 'inline-flex items-center gap-1 rounded-md px-4 py-2 text-sm font-medium shadow-sm '.$classes;
@endphp
@if ($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $classes]) }}>{{ $slot }}</a>
@else
    <button {{ $attributes->merge(['class' => $classes, 'type' => 'submit']) }}>{{ $slot }}</button>
@endif
