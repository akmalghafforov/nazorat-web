@props(['href'])
<a href="{{ $href }}" {{ $attributes->merge(['class' => 'mb-2 inline-flex items-center gap-1 text-sm text-slate-500 hover:text-slate-900']) }}>
    <span aria-hidden="true">←</span> {{ $slot }}
</a>
