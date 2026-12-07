@props([
    'name' => null,
    'label' => null,
    'options' => [],
    'value' => null,
    'required' => false,
    'requiredWhen' => null,
    'disabled' => false,
    'placeholder' => '—',
    'hint' => null,
    'error' => null,
    'size' => 'md',
])
{{-- Searchable dropdown for long lists. The native <select> stays in the form (visually hidden), so
     submitting, old input, wire:model, x-model and data-autosubmit all work unchanged. --}}
@php
    $id = $attributes->get('id') ?? ($name ? str_replace(['[', ']', '.'], '_', $name) : 'ss-'.\Illuminate\Support\Str::random(6));
    $errorKey = $error ?? $name;
    $selected = $name ? old($name, $value) : $value;
    $small = $size === 'sm';
@endphp
<div {{ $attributes->only('class') }}>
    @if ($label)
        <label for="{{ $id }}-button" class="block text-sm font-medium text-slate-700">{{ $label }}@if($required) <span class="text-red-600">*</span>@elseif($requiredWhen) <span class="text-red-600" x-show="{{ $requiredWhen }}" x-cloak>*</span>@endif</label>
    @endif
    <div x-data="searchSelect" x-on:click.outside="close()" x-on:keydown.escape.prevent.stop="close(true)" @class(['relative', 'mt-1' => $label])>
        <select id="{{ $id }}" x-ref="select" tabindex="-1" aria-hidden="true" @if($name) name="{{ $name }}" @endif
            @required($required) @disabled($disabled) @if($requiredWhen) x-bind:required="{{ $requiredWhen }}" @endif
            {{ $attributes->except(['class', 'id'])->merge(['class' => 'sr-only']) }}>
            <option value="">{{ $placeholder }}</option>
            @foreach ($options as $key => $text)
                <option value="{{ $key }}" @selected($selected !== null && (string) $selected === (string) $key)>{{ $text }}</option>
            @endforeach
        </select>
        <button type="button" id="{{ $id }}-button" x-ref="button" x-on:click="toggle()"
            x-on:keydown.arrow-down.prevent="open ? move(1) : show()" x-on:keydown.arrow-up.prevent="open && move(-1)" x-on:keydown.enter.prevent="open ? chooseActive() : show()" x-on:keydown="typeAhead($event)"
            aria-haspopup="listbox" x-bind:aria-expanded="open" @if (! $label) aria-label="{{ $placeholder }}" @endif
            @disabled($disabled)
            x-bind:class="invalid ? 'border-red-500 ring-1 ring-red-500' : 'border-slate-300'"
            @class([
                'flex w-full items-center justify-between gap-2 rounded-md border bg-white text-left shadow-sm focus:border-sky-600 focus:outline-none focus:ring-1 focus:ring-sky-600 disabled:bg-slate-100 disabled:text-slate-500',
                'px-3 py-2 text-sm' => ! $small,
                'px-2 py-1 text-xs' => $small,
            ])>
            <span class="truncate" x-bind:class="empty && 'text-slate-500'" x-text="label">{{ collect($options)->get($selected) ?? $placeholder }}</span>
            <svg class="h-4 w-4 shrink-0 text-slate-400" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M10 3a.75.75 0 01.55.24l3.25 3.5a.75.75 0 11-1.1 1.02L10 4.852 7.3 7.76a.75.75 0 01-1.1-1.02l3.25-3.5A.75.75 0 0110 3zm-3.76 9.2a.75.75 0 011.06.04l2.7 2.908 2.7-2.908a.75.75 0 111.1 1.02l-3.25 3.5a.75.75 0 01-1.1 0l-3.25-3.5a.75.75 0 01.04-1.06z" clip-rule="evenodd"/></svg>
        </button>
        <div x-show="open" x-cloak x-ref="panel"
             class="fixed z-50 rounded-md border border-slate-200 bg-white shadow-lg">
            <div class="border-b border-slate-100 p-2">
                <input type="search" x-ref="search" x-model="query" x-on:input="active = 0" autocomplete="off"
                       x-on:keydown.arrow-down.prevent="move(1)" x-on:keydown.arrow-up.prevent="move(-1)"
                       x-on:keydown.enter.prevent="chooseActive()" x-on:keydown.tab="close()"
                       placeholder="{{ __('Type to search…') }}" aria-label="{{ __('Type to search…') }}"
                       class="block w-full rounded border border-slate-300 px-2 py-1.5 text-sm focus:border-sky-600 focus:outline-none focus:ring-1 focus:ring-sky-600">
            </div>
            <ul x-ref="list" role="listbox" class="max-h-72 overflow-y-auto py-1 text-sm">
                <template x-for="(option, index) in filtered" :key="option.value">
                    <li role="option" x-bind:aria-selected="option.value === $refs.select.value" x-bind:data-active="index === active"
                        x-on:click="choose(option)" x-on:mousemove="active = index"
                        x-bind:class="{ 'bg-sky-50 text-sky-900': index === active, 'font-medium': option.value === $refs.select.value, 'text-slate-500': option.value === '' }"
                        class="cursor-pointer px-3 py-2 leading-snug" x-text="option.text"></li>
                </template>
                <li x-show="filtered.length === 0" class="px-3 py-2 text-slate-500">{{ __('Nothing found.') }}</li>
            </ul>
        </div>
    </div>
    @if ($hint)<p class="mt-1 text-xs text-slate-500">{{ $hint }}</p>@endif
    @if ($errorKey)
        @error($errorKey)<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
    @endif
</div>
