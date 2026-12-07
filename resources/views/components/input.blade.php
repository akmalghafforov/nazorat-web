@props(['name', 'label', 'type' => 'text', 'value' => null, 'required' => false, 'requiredWhen' => null, 'disabled' => false, 'hint' => null, 'suffix' => null])
{{-- requiredWhen: an Alpine expression; the field is required (and marked *) only while it is true. --}}
@php
    $defaults = ['class' => 'mt-1 block w-full rounded-md border border-slate-300 px-3 py-2 text-sm shadow-sm focus:border-sky-600 focus:outline-none focus:ring-1 focus:ring-sky-600 disabled:bg-slate-100 disabled:text-slate-500'];
    if ($type === 'number') {
        $defaults['inputmode'] = 'decimal';
    } elseif ($type === 'tel') {
        $defaults['inputmode'] = 'tel';
        $defaults['autocomplete'] = 'tel';
    }
    if ($errors->has($name)) {
        $defaults['aria-invalid'] = 'true';
        $defaults['class'] = str_replace('border-slate-300', 'border-red-400', $defaults['class']);
    }
@endphp
<div {{ $attributes->only('class') }}>
    <label for="{{ $name }}" class="block text-sm font-medium text-slate-700">{{ $label }}@if($required) <span class="text-red-600">*</span>@elseif($requiredWhen) <span class="text-red-600" x-show="{{ $requiredWhen }}" x-cloak>*</span>@endif</label>
    <input id="{{ $name }}" name="{{ $name }}" type="{{ $type }}" value="{{ old($name, $value) }}"
        @required($required) @disabled($disabled) @if($requiredWhen) x-bind:required="{{ $requiredWhen }}" @endif
        {{ $attributes->except('class')->merge($defaults) }}>
    @if ($hint)<p class="mt-1 text-xs text-slate-500">{{ $hint }}</p>@endif
    @error($name)<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
</div>
