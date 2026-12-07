@php
    $catalogue = $substances->mapWithKeys(fn ($s) => [$s->id => ['unit' => $s->unit, 'pure' => $s->pure_per_unit !== null, 'pureUnit' => $s->pure_unit]]);
    $prescriptionNoRequired = $prescriptionRequired ? "['dispense','prescription_issued'].includes(type)" : "type === 'prescription_issued'";
    $prescriberRequired = $prescriptionRequired ? "type === 'dispense'" : null;
    $known = $knownItems->filter(fn ($i) => str_starts_with((string) $i->item_key, 'n:'));
@endphp
<x-layouts.app :title="__('New operation')">
    <x-back-link :href="route('journal.index')">{{ __('Operations journal') }}</x-back-link>
    <x-page-header :title="__('New operation')" />

    <form method="POST" action="{{ route('journal.store') }}" enctype="multipart/form-data" class="max-w-3xl space-y-6" data-submit-once
          x-data="{
              type: @js(old('type', 'receipt')),
              pick: @js((string) old('substance_id', '')),
              catalogue: @js($catalogue),
              get item() { return this.catalogue[this.pick] ?? null },
              get unit() { return this.item ? this.item.unit : '' },
              get needsPure() { return ['destruction', 'import', 'export'].includes(this.type) && ! (this.item && this.item.pure) },
              fillKnown(value) {
                  if (! value) return;
                  const o = JSON.parse(value);
                  document.getElementById('substance_name').value = o.n;
                  document.getElementById('dosage_form').value = o.d;
                  document.getElementById('unit').value = o.u ?? '';
                  document.getElementById('category').value = o.c;
              },
          }">
        @csrf
        <x-form-errors>
            @if (old('type') === 'dispense' && ! $errors->has('attachment'))
                <p class="mt-1">{{ __('Attach the prescription copy again: browsers do not keep a chosen file after an error.') }}</p>
            @endif
        </x-form-errors>

        <x-card>
            <div class="grid gap-4 md:grid-cols-2">
                <x-select name="type" :label="__('Operation')" :options="$types" :value="'receipt'" required x-model="type" :placeholder="__('Choose an operation')" />
                <x-input name="operation_date" type="date" :label="__('Date')" :value="now()->toDateString()" required max="{{ now()->toDateString() }}" min="2020-01-01" />
            </div>
            <p class="mt-3 text-xs text-slate-500" x-show="type === 'opening_balance'" x-cloak>{{ __('Enter the opening balance on 1 January, before the first movement of the item.') }}</p>
            <p class="mt-3 text-xs text-slate-500" x-show="type === 'prescription_issued'" x-cloak>{{ __('Records the prescription only. The stock changes when the drug is actually dispensed.') }}</p>
        </x-card>

        <x-card>
            <h2 class="mb-4 font-semibold">{{ __('Item') }}</h2>
            <div class="grid gap-4 md:grid-cols-2">
                @if ($substances->isNotEmpty())
                    <x-search-select class="md:col-span-2" name="substance_id" :label="__('From the substance catalogue')"
                        :options="$substances->mapWithKeys(fn ($s) => [$s->id => $s->fullName()])"
                        :placeholder="'— '.__('not in the catalogue: type it below').' —'" x-model="pick" />
                @endif
                @if ($known->isNotEmpty())
                    <div class="md:col-span-2" x-show="!pick">
                        <x-search-select :label="__('Item already in your journal')" :placeholder="'— '.__('choose to fill the fields below').' —'"
                            :options="$known->mapWithKeys(fn ($i) => [json_encode(['n' => $i->substance_name, 'd' => $i->dosage_form, 'u' => $i->unit, 'c' => $i->category], JSON_UNESCAPED_UNICODE) => $i->substance_name.' — '.$i->dosage_form])"
                            x-on:change="fillKnown($event.target.value)" />
                    </div>
                @endif
                <div x-show="!pick" class="contents">
                    <x-input name="substance_name" :label="__('Name')" required-when="!pick" :hint="__('Name and strength, e.g. Морфин 1% 1 мл')" />
                    <x-input name="dosage_form" :label="__('Dosage form')" required-when="!pick" />
                    <x-input name="unit" :label="__('Unit of account')" :hint="__('e.g. ampoule, tablet, g')" list="unit-suggestions" />
                    <x-select name="category" :label="__('Group on the report form')" :options="$categories" required-when="!pick" />
                </div>
                <div>
                    <label for="quantity" class="block text-sm font-medium text-slate-700">{{ __('Quantity') }} <span class="text-red-600">*</span></label>
                    <div class="mt-1 flex items-center gap-2">
                        <input id="quantity" name="quantity" type="number" inputmode="decimal" step="0.001" min="0.001" required value="{{ old('quantity') }}"
                               @class(['block w-full rounded-md border px-3 py-2 text-right text-sm tabular-nums shadow-sm focus:border-sky-600 focus:outline-none focus:ring-1 focus:ring-sky-600', 'border-red-400' => $errors->has('quantity'), 'border-slate-300' => ! $errors->has('quantity')])>
                        <span class="shrink-0 text-sm text-slate-600" x-show="unit" x-text="unit" x-cloak></span>
                    </div>
                    @error('quantity')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                </div>
                <div class="grid grid-cols-3 gap-2" x-show="['destruction','import','export','receipt'].includes(type)">
                    <x-input class="col-span-2" name="pure_amount" type="number" step="0.000001" min="0" :label="__('Pure substance')" required-when="needsPure" :hint="__('Filled from the catalogue when empty')" />
                    <x-input name="pure_unit" :label="__('Unit')" list="pure-unit-suggestions" x-bind:placeholder="item ? item.pureUnit : ''" />
                </div>
            </div>
            <datalist id="unit-suggestions">@foreach ($substances->pluck('unit')->merge($known->pluck('unit'))->filter()->unique()->sort() as $u)<option value="{{ $u }}">@endforeach</datalist>
            <datalist id="pure-unit-suggestions">@foreach (['mg', 'g', 'mcg', 'ml', 'мг', 'г', 'мкг', 'мл'] as $u)<option value="{{ $u }}">@endforeach</datalist>
        </x-card>

        <x-card>
            <h2 class="mb-4 font-semibold">{{ __('Details') }}</h2>
            <div class="grid gap-4 md:grid-cols-2">
                <div x-show="type === 'receipt'" class="md:col-span-2"><x-input name="counterparty" :label="__('Received from (supplier)')" required-when="type === 'receipt'" /></div>
                <div x-show="['dispense','prescription_issued'].includes(type)" class="contents">
                    <x-input name="patient_code" :label="__('Patient / recipient code')" required-when="['dispense','prescription_issued'].includes(type)" autocomplete="off" :hint="__('Do not enter patient names: use the code from your register')" />
                    <x-input name="prescription_no" :label="__('Prescription no.')" :required-when="$prescriptionNoRequired" autocomplete="off" />
                    <x-input class="md:col-span-2" name="prescriber" :label="__('Prescribed by (institution)')" :required-when="$prescriberRequired" />
                </div>
                <div x-show="type === 'dispense'" class="md:col-span-2">
                    <label for="attachment" class="block text-sm font-medium text-slate-700">{{ __('Prescription copy') }} @if($prescriptionRequired)<span class="text-red-600">*</span>@endif</label>
                    <input id="attachment" type="file" name="attachment" accept=".jpg,.jpeg,.png,.pdf" class="mt-1 block w-full text-sm file:mr-3 file:rounded-md file:border-0 file:bg-slate-100 file:px-3 file:py-2 file:text-sm file:font-medium hover:file:bg-slate-200"
                           @if($prescriptionRequired) x-bind:required="type === 'dispense'" @endif>
                    <p class="mt-1 text-xs text-slate-500">{{ __('JPEG, PNG or PDF up to 3 MB') }}</p>
                    @error('attachment')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                </div>
                <div x-show="type === 'destruction'" class="md:col-span-2"><x-input name="reason" :label="__('Reason for destruction')" required-when="type === 'destruction'" :hint="__('e.g. expired')" /></div>
                <div x-show="type === 'import'" class="md:col-span-2"><x-input name="country" :label="__('From country')" required-when="type === 'import'" x-bind:disabled="type !== 'import'" /></div>
                <div x-show="type === 'export'" class="md:col-span-2"><x-input name="country" :label="__('To country')" required-when="type === 'export'" x-bind:disabled="type !== 'export'" /></div>
                <div class="md:col-span-2">
                    <label for="note" class="block text-sm font-medium text-slate-700">{{ __('Note') }}</label>
                    <textarea id="note" name="note" rows="2" class="mt-1 block w-full rounded-md border border-slate-300 px-3 py-2 text-sm">{{ old('note') }}</textarea>
                </div>
            </div>
        </x-card>

        <div class="flex flex-wrap gap-2">
            <x-button :data-busy="__('Saving…')">{{ __('Record in journal') }}</x-button>
            <x-button variant="secondary" :href="route('journal.index')">{{ __('Cancel') }}</x-button>
        </div>
    </form>
</x-layouts.app>
