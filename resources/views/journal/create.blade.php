<x-layouts.app :title="__('New operation')">
    <x-page-header :title="__('New operation')" />

    <form method="POST" action="{{ route('journal.store') }}" enctype="multipart/form-data" class="max-w-3xl space-y-6"
          x-data="{ type: @js(old('type', 'receipt')), pick: @js(old('substance_id', '')), known: '' }">
        @csrf
        <x-card>
            <div class="grid gap-4 md:grid-cols-2">
                <div>
                    <label class="block text-sm font-medium text-slate-700">{{ __('Operation') }} <span class="text-red-600">*</span></label>
                    <select name="type" x-model="type" class="mt-1 block w-full rounded-md border border-slate-300 bg-white px-3 py-2 text-sm">
                        @foreach ($types as $k => $label)<option value="{{ $k }}">{{ $label }}</option>@endforeach
                    </select>
                    @error('type')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                </div>
                <x-input name="operation_date" type="date" :label="__('Date')" :value="now()->toDateString()" required />
            </div>
            <p class="mt-3 text-xs text-slate-500" x-show="type === 'opening_balance'">{{ __('Enter the opening balance on 1 January, before the first movement of the item.') }}</p>
            <p class="mt-3 text-xs text-slate-500" x-show="type === 'prescription_issued'">{{ __('Records the prescription only. The stock changes when the drug is actually dispensed.') }}</p>
        </x-card>

        <x-card>
            <h2 class="mb-4 font-semibold">{{ __('Item') }}</h2>
            <div class="grid gap-4 md:grid-cols-2">
                @if ($substances->isNotEmpty())
                    <div class="md:col-span-2">
                        <label class="block text-sm font-medium text-slate-700">{{ __('From the substance catalogue') }}</label>
                        <select name="substance_id" x-model="pick" class="mt-1 block w-full rounded-md border border-slate-300 bg-white px-3 py-2 text-sm">
                            <option value="">— {{ __('not in the catalogue: type it below') }} —</option>
                            @foreach ($substances as $s)<option value="{{ $s->id }}">{{ $s->fullName() }}</option>@endforeach
                        </select>
                    </div>
                @endif
                @if ($knownItems->where('item_key', '!=', null)->filter(fn ($i) => str_starts_with($i->item_key, 'n:'))->isNotEmpty())
                    <div class="md:col-span-2" x-show="!pick">
                        <label class="block text-sm font-medium text-slate-700">{{ __('Item already in your journal') }}</label>
                        <select x-model="known" @change="if (known) { const o = JSON.parse(known); $refs.name.value = o.n; $refs.df.value = o.d; $refs.unit.value = o.u ?? ''; $refs.cat.value = o.c; }"
                                class="mt-1 block w-full rounded-md border border-slate-300 bg-white px-3 py-2 text-sm">
                            <option value="">—</option>
                            @foreach ($knownItems->filter(fn ($i) => str_starts_with($i->item_key, 'n:')) as $i)
                                <option value="{{ json_encode(['n' => $i->substance_name, 'd' => $i->dosage_form, 'u' => $i->unit, 'c' => $i->category], JSON_UNESCAPED_UNICODE) }}">{{ $i->substance_name }} — {{ $i->dosage_form }}</option>
                            @endforeach
                        </select>
                    </div>
                @endif
                <div x-show="!pick" class="contents">
                    <x-input name="substance_name" :label="__('Name')" x-ref="name" x-bind:required="!pick" :hint="__('Name and strength, e.g. Морфин 1% 1 мл')" />
                    <x-input name="dosage_form" :label="__('Dosage form')" x-ref="df" x-bind:required="!pick" />
                    <x-input name="unit" :label="__('Unit of account')" x-ref="unit" :hint="__('e.g. ampoule, tablet, g')" />
                    <x-select name="category" :label="__('Group on the report form')" :options="$categories" x-ref="cat" />
                </div>
                <x-input name="quantity" type="number" step="0.001" min="0" :label="__('Quantity')" required />
                <div class="grid grid-cols-3 gap-2" x-show="['destruction','import','export','receipt'].includes(type)">
                    <x-input class="col-span-2" name="pure_amount" type="number" step="0.000001" min="0" :label="__('Pure substance')" :hint="__('Filled from the catalogue when empty')" />
                    <x-input name="pure_unit" :label="__('Unit')" />
                </div>
            </div>
        </x-card>

        <x-card>
            <h2 class="mb-4 font-semibold">{{ __('Details') }}</h2>
            <div class="grid gap-4 md:grid-cols-2">
                <div x-show="type === 'receipt'" class="md:col-span-2"><x-input name="counterparty" :label="__('Received from (supplier)')" /></div>
                <div x-show="['dispense','prescription_issued'].includes(type)" class="contents">
                    <x-input name="patient_code" :label="__('Patient / recipient code')" :hint="__('Do not enter patient names: use the code from your register')" />
                    <x-input name="prescription_no" :label="__('Prescription no.')" />
                    <x-input class="md:col-span-2" name="prescriber" :label="__('Prescribed by (institution)')" />
                </div>
                <div x-show="type === 'dispense'" class="md:col-span-2">
                    <label class="block text-sm font-medium text-slate-700">{{ __('Prescription copy') }} @if($prescriptionRequired)<span class="text-red-600">*</span>@endif</label>
                    <input type="file" name="attachment" accept=".jpg,.jpeg,.png,.pdf" class="mt-1 block w-full text-sm">
                    <p class="mt-1 text-xs text-slate-500">{{ __('JPEG, PNG or PDF up to 3 MB') }}</p>
                    @error('attachment')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                </div>
                <div x-show="type === 'destruction'" class="md:col-span-2"><x-input name="reason" :label="__('Reason for destruction')" :hint="__('e.g. expired')" /></div>
                <div x-show="type === 'import'" class="md:col-span-2"><x-input name="country" :label="__('From country')" x-bind:disabled="type !== 'import'" /></div>
                <div x-show="type === 'export'" class="md:col-span-2"><x-input name="country" :label="__('To country')" x-bind:disabled="type !== 'export'" /></div>
                <div class="md:col-span-2">
                    <label class="block text-sm font-medium text-slate-700">{{ __('Note') }}</label>
                    <textarea name="note" rows="2" class="mt-1 block w-full rounded-md border border-slate-300 px-3 py-2 text-sm">{{ old('note') }}</textarea>
                </div>
            </div>
        </x-card>

        <div class="flex gap-2">
            <x-button>{{ __('Record in journal') }}</x-button>
            <x-button variant="secondary" :href="route('journal.index')">{{ __('Cancel') }}</x-button>
        </div>
    </form>
</x-layouts.app>
