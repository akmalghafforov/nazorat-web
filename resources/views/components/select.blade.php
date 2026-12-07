@props(['name', 'label', 'options' => [], 'value' => null, 'required' => false, 'disabled' => false, 'placeholder' => '—'])
<div {{ $attributes->only('class') }}>
    <label for="{{ $name }}" class="block text-sm font-medium text-slate-700">{{ $label }}@if($required) <span class="text-red-600">*</span>@endif</label>
    <select id="{{ $name }}" name="{{ $name }}" @required($required) @disabled($disabled)
        {{ $attributes->except('class')->merge(['class' => 'mt-1 block w-full rounded-md border border-slate-300 bg-white px-3 py-2 text-sm shadow-sm focus:border-sky-600 focus:outline-none focus:ring-1 focus:ring-sky-600 disabled:bg-slate-100 disabled:text-slate-500']) }}>
        <option value="">{{ $placeholder }}</option>
        @foreach ($options as $key => $text)
            <option value="{{ $key }}" @selected((string) old($name, $value) === (string) $key)>{{ $text }}</option>
        @endforeach
    </select>
    @error($name)<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
</div>
