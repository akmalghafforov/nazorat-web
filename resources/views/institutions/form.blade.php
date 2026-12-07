@php($supervisor = auth()->user()->isSupervisor())
<x-layouts.app :title="$institution->exists ? __('Edit institution') : __('Add institution')">
    <x-back-link :href="$institution->exists ? route('institutions.show', $institution) : route('institutions.index')">{{ $institution->exists ? $institution->displayName() : __('Institutions') }}</x-back-link>
    <x-page-header :title="$institution->exists ? __('Edit institution') : __('Add institution')" />

    <form data-submit-once x-data="{ licenseFrom: @js(old('license_from', $institution->license_from?->format('Y-m-d'))) }" method="POST" action="{{ $institution->exists ? route('institutions.update', $institution) : route('institutions.store') }}" class="space-y-6">
        @csrf
        @if ($institution->exists) @method('PUT') @endif
        <x-form-errors />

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
                <x-input name="license_from" type="date" x-model="licenseFrom" :label="__('Valid from')" :value="$institution->license_from?->format('Y-m-d')" :disabled="! $supervisor" />
                <x-input name="license_to" type="date" x-bind:min="licenseFrom" :label="__('Valid to')" :value="$institution->license_to?->format('Y-m-d')" :disabled="! $supervisor" />
            </div>
        </x-card>

        <x-card>
            <h2 class="mb-4 font-semibold">{{ __('Requisites for report forms') }}</h2>
            <div class="grid gap-4 md:grid-cols-2">
                <x-input class="md:col-span-2" name="address" :label="__('Address')" :value="$institution->address" />
                <x-input name="phone" type="tel" placeholder="+992 …" :label="__('Phone')" :value="$institution->phone" />
                <x-input name="fax" type="tel" :label="__('Fax')" :value="$institution->fax" />
                <x-input name="email" type="email" :label="__('Email')" :value="$institution->email" />
                <x-input name="head_name" :label="__('Head of institution')" :value="$institution->head_name" />
                <x-input name="responsible_name" :label="__('Responsible for reporting')" :value="$institution->responsible_name" />
                <x-input name="responsible_position" :label="__('Position of responsible person')" :value="$institution->responsible_position" />
                <x-input name="responsible_phone" type="tel" placeholder="+992 …" :label="__('Responsible person phone')" :value="$institution->responsible_phone" />
            </div>
        </x-card>

        <div class="flex gap-2">
            <x-button :data-busy="__('Saving…')">{{ __('Save') }}</x-button>
            <x-button variant="secondary" :href="$institution->exists ? route('institutions.show', $institution) : route('institutions.index')">{{ __('Cancel') }}</x-button>
        </div>
    </form>

    @if ($institution->exists)
        @can('delete', $institution)
            <div class="mt-10 max-w-3xl rounded-lg border border-red-200 bg-white p-5">
                <h2 class="font-semibold text-red-700">{{ __('Danger zone') }}</h2>
                <p class="mt-1 text-sm text-slate-600">{{ __('Deleting an institution also deletes all its reports and journal entries and unlinks its users. This cannot be undone. To stop it appearing in lists, untick Active instead.') }}</p>
                <form method="POST" action="{{ route('institutions.destroy', $institution) }}" class="mt-3" data-confirm="{{ __('Delete this institution together with all its reports and journal entries?') }}">
                    @csrf @method('DELETE')
                    <x-button variant="danger">{{ __('Delete') }}</x-button>
                </form>
            </div>
        @endcan
    @endif
</x-layouts.app>
