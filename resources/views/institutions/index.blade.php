<x-layouts.app :title="__('Institutions')">
    <x-page-header :title="__('Institutions')">
        @can('create', App\Models\Institution::class)
            <x-button :href="route('institutions.create')">+ {{ __('Add institution') }}</x-button>
        @endcan
    </x-page-header>
    <livewire:institution-table />
</x-layouts.app>
