@props(['name', 'label', 'checked' => false, 'disabled' => false])
<label class="inline-flex items-center gap-2 text-sm text-slate-700">
    <input type="hidden" name="{{ $name }}" value="0" @disabled($disabled)>
    <input type="checkbox" name="{{ $name }}" value="1" @checked(old($name, $checked)) @disabled($disabled) class="rounded border-slate-300">
    {{ $label }}
</label>
