<x-layouts.app :title="__('Substance catalogue')">
    <x-page-header :title="__('Substance catalogue')">
        @can('create', App\Models\Substance::class)
            <x-button :href="route('substances.create')">+ {{ __('Add substance') }}</x-button>
        @endcan
    </x-page-header>
    <livewire:substance-table />
</x-layouts.app>
