@props(['name', 'label', 'options' => [], 'value' => null, 'required' => false, 'requiredWhen' => null, 'disabled' => false, 'placeholder' => '—', 'hint' => null])
<div {{ $attributes->only('class') }}>
    <label for="{{ $name }}" class="block text-sm font-medium text-slate-700">{{ $label }}@if($required) <span class="text-red-600">*</span>@elseif($requiredWhen) <span class="text-red-600" x-show="{{ $requiredWhen }}" x-cloak>*</span>@endif</label>
    <select id="{{ $name }}" name="{{ $name }}" @required($required) @disabled($disabled) @if($requiredWhen) x-bind:required="{{ $requiredWhen }}" @endif
        {{ $attributes->except('class')->merge(['class' => 'mt-1 block w-full rounded-md border bg-white px-3 py-2 text-sm shadow-sm focus:border-sky-600 focus:outline-none focus:ring-1 focus:ring-sky-600 disabled:bg-slate-100 disabled:text-slate-500 '.($errors->has($name) ? 'border-red-400' : 'border-slate-300')]) }}>
        <option value="">{{ $placeholder }}</option>
        @foreach ($options as $key => $text)
            <option value="{{ $key }}" @selected((string) old($name, $value) === (string) $key)>{{ $text }}</option>
        @endforeach
    </select>
    @if ($hint)<p class="mt-1 text-xs text-slate-500">{{ $hint }}</p>@endif
    @error($name)<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
</div>
