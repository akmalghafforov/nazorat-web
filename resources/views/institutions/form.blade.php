@php($supervisor = auth()->user()->isSupervisor())
<x-layouts.app :title="$institution->exists ? __('Edit institution') : __('Add institution')">
    <x-page-header :title="$institution->exists ? __('Edit institution') : __('Add institution')" />

    <form method="POST" action="{{ $institution->exists ? route('institutions.update', $institution) : route('institutions.store') }}" class="space-y-6">
        @csrf
        @if ($institution->exists) @method('PUT') @endif

        <x-card>
            <h2 class="mb-4 font-semibold">{{ __('Institution') }}</h2>
            <div class="grid gap-4 md:grid-cols-2">
                <x-input class="md:col-span-2" name="name" :label="__('Name')" :value="$institution->name" required :disabled="! $supervisor" />
                <x-select name="type" :label="__('Type')" :options="$types" :value="$institution->type?->value" required :disabled="! $supervisor" />
                <x-select name="district_id" :label="__('District / city')" :options="$districts" :value="$institution->district_id" :disabled="! $supervisor" />
                <x-input name="network" :label="__('Network')" :value="$institution->network" :disabled="! $supervisor" :hint="__('For pharmacy chains with several branches')" />
                <x-input name="branch_no" :label="__('Branch no.')" :value="$institution->branch_no" :disabled="! $supervisor" />
            </div>
            @if ($supervisor)
                <div class="mt-4"><x-checkbox name="is_active" :label="__('Active')" :checked="$institution->is_active" /></div>
            @endif
        </x-card>

        <x-card>
            <h2 class="mb-4 font-semibold">{{ __('Licence') }}</h2>
            <div class="grid gap-4 md:grid-cols-3">
                <x-input name="license_number" :label="__('Licence no.')" :value="$institution->license_number" :disabled="! $supervisor" />
                <x-input name="license_from" type="date" :label="__('Valid from')" :value="$institution->license_from?->format('Y-m-d')" :disabled="! $supervisor" />
                <x-input name="license_to" type="date" :label="__('Valid to')" :value="$institution->license_to?->format('Y-m-d')" :disabled="! $supervisor" />
            </div>
        </x-card>

        <x-card>
            <h2 class="mb-4 font-semibold">{{ __('Requisites for report forms') }}</h2>
            <div class="grid gap-4 md:grid-cols-2">
                <x-input class="md:col-span-2" name="address" :label="__('Address')" :value="$institution->address" />
                <x-input name="phone" :label="__('Phone')" :value="$institution->phone" />
                <x-input name="fax" :label="__('Fax')" :value="$institution->fax" />
                <x-input name="email" type="email" :label="__('Email')" :value="$institution->email" />
                <x-input name="head_name" :label="__('Head of institution')" :value="$institution->head_name" />
                <x-input name="responsible_name" :label="__('Responsible for reporting')" :value="$institution->responsible_name" />
                <x-input name="responsible_position" :label="__('Position of responsible person')" :value="$institution->responsible_position" />
                <x-input name="responsible_phone" :label="__('Responsible person phone')" :value="$institution->responsible_phone" />
            </div>
        </x-card>

        <div class="flex gap-2">
            <x-button>{{ __('Save') }}</x-button>
            <x-button variant="secondary" :href="$institution->exists ? route('institutions.show', $institution) : route('institutions.index')">{{ __('Cancel') }}</x-button>
        </div>
    </form>

    @if ($institution->exists)
        @can('delete', $institution)
            <form method="POST" action="{{ route('institutions.destroy', $institution) }}" class="mt-8" onsubmit="return confirm(@js(__('Delete this institution?')))">
                @csrf @method('DELETE')
                <x-button variant="danger">{{ __('Delete') }}</x-button>
            </form>
        @endcan
    @endif
</x-layouts.app>
