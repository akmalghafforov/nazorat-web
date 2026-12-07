@php
    use App\Enums\ReportForm;
    use App\Services\ReportService;
    use App\Support\Num;
    $form = $report->form;
    $cell = 'w-full rounded border border-slate-300 px-2 py-1 text-sm focus:border-sky-600 focus:outline-none focus:ring-1 focus:ring-sky-600';
    $num = $cell.' text-right tabular-nums';
@endphp
<div x-data>
    @if (session('status'))
        <div class="mb-4 rounded-md border border-emerald-200 bg-emerald-50 px-4 py-2 text-sm text-emerald-800">{{ session('status') }}</div>
    @endif
    @if ($report->status->value === 'returned' && $report->review_comment)
        <div class="mb-4 rounded-md border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900">
            <div class="font-medium">{{ __('Returned for correction') }}</div>
            <div class="mt-1 whitespace-pre-line">{{ $report->review_comment }}</div>
        </div>
    @endif
    @if ($errors->any())
        <div class="mb-4 rounded-md border border-red-200 bg-red-50 px-4 py-2 text-sm text-red-800">{{ __('Please correct the highlighted fields.') }}</div>
    @endif

    <details class="mb-6 rounded-lg border border-slate-200 bg-white shadow-sm" @if($errors->has('header.*')) open @endif>
        <summary class="cursor-pointer px-5 py-4 font-semibold">{{ __('Requisites printed on the form') }}
            <span class="ml-2 text-sm font-normal text-slate-500">{{ $report->institution_name }}</span>
        </summary>
        <div class="grid gap-4 border-t border-slate-100 px-5 py-4 md:grid-cols-3">
            @foreach ([
                'email' => [__('Email'), 'email'], 'address' => [__('Address'), 'text'], 'phone' => [__('Phone'), 'tel'],
                'fax' => [__('Fax'), 'tel'], 'license_number' => [__('Licence no.'), 'text'],
                'license_from' => [__('Valid from'), 'date'], 'license_to' => [__('Valid to'), 'date'],
                'head_name' => [__('Head of institution'), 'text'], 'responsible_name' => [__('Responsible for reporting'), 'text'],
                'responsible_position' => [__('Position of responsible person'), 'text'], 'responsible_phone' => [__('Responsible person phone'), 'tel'],
                'compiled_on' => [__('Date compiled'), 'date'],
            ] as $field => [$label, $type])
                @continue(in_array($field, ['license_number', 'license_from', 'license_to']) && $form !== ReportForm::Usage)
                <div>
                    <label for="header-{{ $field }}" class="block text-sm font-medium text-slate-700">{{ $label }}@if (in_array($field, ['head_name', 'responsible_name', 'compiled_on'])) <span class="text-red-600" title="{{ __('Required to submit') }}">*</span>@endif</label>
                    <input id="header-{{ $field }}" type="{{ $type }}" wire:model.blur="header.{{ $field }}" class="mt-1 {{ $cell }} py-2"
                        @if ($type === 'tel') inputmode="tel" autocomplete="tel" @endif
                        @if ($field === 'license_to') x-bind:min="$wire.header.license_from" @endif>
                    @error('header.'.$field)<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                </div>
            @endforeach
        </div>
    </details>

    @if ($substances->isNotEmpty())
        <datalist id="dosage-forms">@foreach ($substances->pluck('dosage_form')->unique() as $df)<option value="{{ $df }}">@endforeach</datalist>
    @endif

    <div class="overflow-x-auto rounded-lg border border-slate-200 bg-white shadow-sm">
        <table class="min-w-full text-sm">
            <thead class="bg-slate-50 text-xs font-semibold text-slate-600">
                <tr class="text-left">
                    <th class="w-8 px-2 py-2">№</th>
                    <th class="min-w-64 px-2 py-2">{{ __('Name of narcotic drug, psychotropic, potent, toxic substance or precursor') }}</th>
                    <th class="min-w-36 px-2 py-2">{{ __('Dosage form') }}</th>
                    @if ($form === ReportForm::Usage)
                        <th class="w-28 px-2 py-2 text-right">{{ __('Opening stock') }}</th>
                        <th class="w-28 px-2 py-2 text-right">{{ __('Received') }}</th>
                        <th class="w-28 px-2 py-2 text-right">{{ __('Used') }}</th>
                        <th class="w-28 px-2 py-2 text-right">{{ __('Closing stock') }}</th>
                    @else
                        <th class="w-28 px-2 py-2 text-right">{{ __('Quantity') }}</th>
                        <th class="w-40 px-2 py-2">{{ __('Pure substance') }}</th>
                        @if ($form === ReportForm::Destruction)
                            <th class="min-w-48 px-2 py-2">{{ __('Reason for destruction') }}</th>
                        @else
                            <th class="min-w-32 px-2 py-2">{{ __('From country') }}</th>
                            <th class="min-w-32 px-2 py-2">{{ __('To country') }}</th>
                        @endif
                    @endif
                    <th class="w-8"></th>
                </tr>
            </thead>
            @foreach ($categories as $category)
                @php($indexes = collect($rows)->filter(fn ($r) => $r['category'] === $category->value)->keys())
                <tbody class="border-t border-slate-200">
                    <tr class="bg-slate-100/70">
                        <td colspan="10" class="px-2 py-2 text-xs font-semibold tracking-wide text-slate-700">{{ $category->formHeading() }}</td>
                    </tr>
                    @if ($indexes->isEmpty())
                        <tr><td></td><td colspan="9" class="px-2 pt-2 text-xs text-slate-400">{{ __('No rows in this group. Leave it empty if the institution has nothing to report here.') }}</td></tr>
                    @endif
                    @foreach ($indexes as $n => $i)
                        @php($row = $rows[$i])
                        <tr wire:key="row-{{ $i }}-{{ $category->value }}" class="align-top">
                            <td class="px-2 py-2 text-slate-500">{{ $n + 1 }}</td>
                            <td class="px-2 py-1">
                                @if ($substances->where('category', $category)->isNotEmpty())
                                    <x-search-select class="mb-1" size="sm" wire:model.live="rows.{{ $i }}.substance_id" id="row-{{ $i }}-substance"
                                        :value="$row['substance_id']" :placeholder="__('— from catalogue —')"
                                        :options="$catalogue[$category->value]" />
                                @endif
                                <input type="text" wire:model.blur="rows.{{ $i }}.substance_name" class="{{ $cell }}" placeholder="{{ __('Name') }}" aria-label="{{ __('Name') }}" required>
                                @error("rows.$i.substance_name")<p class="text-xs text-red-600">{{ $message }}</p>@enderror
                            </td>
                            <td class="px-2 py-1">
                                <input type="text" list="dosage-forms" wire:model.blur="rows.{{ $i }}.dosage_form" class="{{ $cell }}" placeholder="{{ __('e.g. ampoule') }}">
                                @error("rows.$i.dosage_form")<p class="text-xs text-red-600">{{ $message }}</p>@enderror
                            </td>
                            @if ($form === ReportForm::Usage)
                                @foreach (['opening_qty', 'received_qty', 'used_qty'] as $f)
                                    <td class="px-2 py-1">
                                        <input type="number" inputmode="decimal" step="0.001" min="0" aria-label="{{ __(['opening_qty' => 'Opening stock', 'received_qty' => 'Received', 'used_qty' => 'Used'][$f]) }}" wire:model.live.debounce.400ms="rows.{{ $i }}.{{ $f }}" class="{{ $num }}">
                                        @error("rows.$i.$f")<p class="text-xs text-red-600">{{ $message }}</p>@enderror
                                    </td>
                                @endforeach
                                @php($closing = ReportService::closing($row))
                                <td @class(['px-2 py-2 text-right font-medium tabular-nums', 'text-red-600' => $closing < 0])>{{ Num::fmt($closing) }}</td>
                            @else
                                <td class="px-2 py-1">
                                    <input type="number" inputmode="decimal" step="0.001" min="0" aria-label="{{ __('Quantity') }}" wire:model.blur="rows.{{ $i }}.quantity" class="{{ $num }}">
                                    @error("rows.$i.quantity")<p class="text-xs text-red-600">{{ $message }}</p>@enderror
                                </td>
                                <td class="px-2 py-1">
                                    <div class="flex gap-1">
                                        <input type="number" inputmode="decimal" step="0.000001" min="0" aria-label="{{ __('Pure substance') }}" wire:model.blur="rows.{{ $i }}.pure_amount" class="{{ $num }}">
                                        <input type="text" wire:model.blur="rows.{{ $i }}.pure_unit" class="{{ $cell }} w-16" placeholder="{{ __('mg') }}">
                                    </div>
                                    @error("rows.$i.pure_amount")<p class="text-xs text-red-600">{{ $message }}</p>@enderror
                                    @error("rows.$i.pure_unit")<p class="text-xs text-red-600">{{ $message }}</p>@enderror
                                </td>
                                @if ($form === ReportForm::Destruction)
                                    <td class="px-2 py-1">
                                        <input type="text" wire:model.blur="rows.{{ $i }}.reason" class="{{ $cell }}" placeholder="{{ __('e.g. expired') }}">
                                        @error("rows.$i.reason")<p class="text-xs text-red-600">{{ $message }}</p>@enderror
                                    </td>
                                @else
                                    @foreach (['from_country', 'to_country'] as $f)
                                        <td class="px-2 py-1">
                                            <input type="text" wire:model.blur="rows.{{ $i }}.{{ $f }}" class="{{ $cell }}">
                                            @error("rows.$i.$f")<p class="text-xs text-red-600">{{ $message }}</p>@enderror
                                        </td>
                                    @endforeach
                                @endif
                            @endif
                            <td class="px-2 py-2 text-right">
                                @php($filled = filled($row['substance_name']) || collect(['opening_qty', 'received_qty', 'used_qty', 'quantity'])->contains(fn ($f) => (float) ($row[$f] ?? 0) != 0))
                                <button type="button" wire:click="removeRow({{ $i }})" @if ($filled) wire:confirm="{{ __('Delete this row?') }}" @endif
                                        class="rounded p-1 text-slate-400 hover:bg-red-50 hover:text-red-600" title="{{ __('Delete row') }}" aria-label="{{ __('Delete row') }}">✕</button>
                            </td>
                        </tr>
                    @endforeach
                    <tr>
                        <td></td>
                        <td colspan="9" class="px-2 pb-3 pt-1">
                            <button type="button" wire:click="addRow('{{ $category->value }}')" class="text-sm text-sky-700 hover:underline">+ {{ __('Add row') }}</button>
                        </td>
                    </tr>
                </tbody>
            @endforeach
        </table>
    </div>

    <div class="sticky bottom-0 z-10 mt-6 flex flex-wrap items-center gap-x-3 gap-y-2 border-t border-slate-200 bg-slate-50/95 py-3 backdrop-blur sm:py-4"
         x-data x-on:beforeunload.window="if ($wire.dirty) { $event.preventDefault(); $event.returnValue = ''; }">
        <x-button type="button" wire:click="save" wire:loading.attr="disabled">{{ __('Save') }}</x-button>
        @if ($canSubmit)
            <x-button type="button" variant="secondary" wire:click="submit" wire:loading.attr="disabled" wire:confirm="{{ __('Submit this report? Your changes are saved first. After submission it cannot be changed unless the supervision service returns it.') }}">{{ __('Submit report') }}</x-button>
        @else
            <span class="text-sm text-slate-500">{{ __('The institution head submits the report.') }}</span>
        @endif
        <a href="{{ route('reports.print', $report) }}" target="_blank" class="text-sm text-sky-700 hover:underline">{{ __('Print preview') }}</a>
        <span wire:loading class="text-sm text-slate-500">{{ __('Saving…') }}</span>
        @if ($dirty)
            <span wire:loading.remove class="text-sm text-amber-700">{{ __('Unsaved changes') }}</span>
        @elseif ($savedAt)
            <span wire:loading.remove class="text-sm text-emerald-700">{{ __('Saved at :time', ['time' => $savedAt]) }}</span>
        @endif
    </div>
</div>
