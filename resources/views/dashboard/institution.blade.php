<x-layouts.app :title="__('Overview')">
    <x-page-header :title="__('Overview')" />
    @if ($institution)
        <x-card>
            <div class="text-sm text-slate-500">{{ $institution->type->label() }}</div>
            <div class="mt-1 text-xl font-semibold">{{ $institution->displayName() }}</div>
            <div class="mt-4 flex flex-wrap gap-2">
                <x-button :href="route('reports.create')">+ {{ __('New report') }}</x-button>
                <x-button variant="secondary" :href="route('reports.index')">{{ __('Reports') }}</x-button>
                <x-button variant="secondary" :href="route('institutions.show', $institution)">{{ __('Institution details') }}</x-button>
            </div>
        </x-card>
        @if (! $institution->license_number || ! $institution->email || ! $institution->head_name)
            <x-card class="mt-4 border-amber-200 bg-amber-50">
                <p class="text-sm text-amber-900">{{ __('Some requisites printed on report forms are missing. Ask your institution head or the supervision service to fill them in.') }}</p>
            </x-card>
        @endif
    @else
        <x-card><p class="text-sm text-slate-600">{{ __('Your account is not linked to an institution yet. Contact the supervision service.') }}</p></x-card>
    @endif
</x-layouts.app>
