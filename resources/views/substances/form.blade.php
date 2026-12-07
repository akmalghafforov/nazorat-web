<x-layouts.app :title="$substance->exists ? __('Edit substance') : __('Add substance')">
    <x-back-link :href="route('substances.index')">{{ __('Substance catalogue') }}</x-back-link>
    <x-page-header :title="$substance->exists ? __('Edit substance') : __('Add substance')" />

    <form data-submit-once method="POST" action="{{ $substance->exists ? route('substances.update', $substance) : route('substances.store') }}" class="space-y-6">
        @csrf
        @if ($substance->exists) @method('PUT') @endif
        <x-form-errors />
        <x-card>
            <div class="grid gap-4 md:grid-cols-2">
                <x-input name="name" :label="__('Name')" :value="$substance->name" required />
                <x-input name="inn" :label="__('International name (INN)')" :value="$substance->inn" />
                <x-select name="category" :label="__('Group on the report form')" :options="$categories" :value="$substance->category?->value" required />
                <x-input name="dosage_form" list="dosage-form-suggestions" :label="__('Dosage form')" :value="$substance->dosage_form" required :hint="__('e.g. ampoule solution, tablets')" />
                <x-input name="strength" :label="__('Strength')" :value="$substance->strength" :hint="__('e.g. 2% 1 ml, 10 mg')" />
                <x-input name="unit" list="unit-suggestions" :label="__('Unit of account')" :value="$substance->unit" required :hint="__('e.g. ampoule, tablet, g')" />
                <x-input name="pure_per_unit" type="number" step="0.000001" min="0" :label="__('Pure substance per unit')" :value="$substance->pure_per_unit" />
                <x-input name="pure_unit" list="pure-unit-suggestions" :label="__('Pure substance unit')" :value="$substance->pure_unit" :hint="__('e.g. mg, g')" />
            </div>
            @foreach (['dosage-form-suggestions' => $suggestions['dosage_form'], 'unit-suggestions' => $suggestions['unit'], 'pure-unit-suggestions' => $suggestions['pure_unit']] as $listId => $values)
                <datalist id="{{ $listId }}">@foreach ($values as $v)<option value="{{ $v }}">@endforeach</datalist>
            @endforeach
            <div class="mt-4"><x-checkbox name="is_active" :label="__('Active')" :checked="$substance->is_active" /></div>
        </x-card>
        <div class="flex gap-2">
            <x-button :data-busy="__('Saving…')">{{ __('Save') }}</x-button>
            <x-button variant="secondary" :href="route('substances.index')">{{ __('Cancel') }}</x-button>
        </div>
    </form>

    @if ($substance->exists)
        @can('delete', $substance)
            <div class="mt-10 max-w-3xl rounded-lg border border-red-200 bg-white p-5">
                <h2 class="font-semibold text-red-700">{{ __('Danger zone') }}</h2>
                <p class="mt-1 text-sm text-slate-600">{{ __('Reports and journal entries keep their own copy of the name. To hide the substance from pickers, untick Active instead.') }}</p>
                <form method="POST" action="{{ route('substances.destroy', $substance) }}" class="mt-3" data-confirm="{{ __('Delete this substance?') }}">
                    @csrf @method('DELETE')
                    <x-button variant="danger">{{ __('Delete') }}</x-button>
                </form>
            </div>
        @endcan
    @endif
</x-layouts.app>
