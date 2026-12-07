<x-layouts.app :title="$substance->exists ? __('Edit substance') : __('Add substance')">
    <x-page-header :title="$substance->exists ? __('Edit substance') : __('Add substance')" />

    <form method="POST" action="{{ $substance->exists ? route('substances.update', $substance) : route('substances.store') }}" class="space-y-6">
        @csrf
        @if ($substance->exists) @method('PUT') @endif
        <x-card>
            <div class="grid gap-4 md:grid-cols-2">
                <x-input name="name" :label="__('Name')" :value="$substance->name" required />
                <x-input name="inn" :label="__('International name (INN)')" :value="$substance->inn" />
                <x-select name="category" :label="__('Group on the report form')" :options="$categories" :value="$substance->category?->value" required />
                <x-input name="dosage_form" :label="__('Dosage form')" :value="$substance->dosage_form" required :hint="__('e.g. ampoule solution, tablets')" />
                <x-input name="strength" :label="__('Strength')" :value="$substance->strength" :hint="__('e.g. 2% 1 ml, 10 mg')" />
                <x-input name="unit" :label="__('Unit of account')" :value="$substance->unit" required :hint="__('e.g. ampoule, tablet, g')" />
                <x-input name="pure_per_unit" type="number" step="0.000001" min="0" :label="__('Pure substance per unit')" :value="$substance->pure_per_unit" />
                <x-input name="pure_unit" :label="__('Pure substance unit')" :value="$substance->pure_unit" :hint="__('e.g. mg, g')" />
            </div>
            <div class="mt-4"><x-checkbox name="is_active" :label="__('Active')" :checked="$substance->is_active" /></div>
        </x-card>
        <div class="flex gap-2">
            <x-button>{{ __('Save') }}</x-button>
            <x-button variant="secondary" :href="route('substances.index')">{{ __('Cancel') }}</x-button>
        </div>
    </form>

    @if ($substance->exists)
        @can('delete', $substance)
            <form method="POST" action="{{ route('substances.destroy', $substance) }}" class="mt-8" onsubmit="return confirm(@js(__('Delete this substance?')))">
                @csrf @method('DELETE')
                <x-button variant="danger">{{ __('Delete') }}</x-button>
            </form>
        @endcan
    @endif
</x-layouts.app>
