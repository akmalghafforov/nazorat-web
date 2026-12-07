<x-layouts.app :title="$report->title()">
    <x-page-header :title="$report->title()">
        <x-button variant="secondary" :href="route('reports.show', $report)">{{ __('Back') }}</x-button>
    </x-page-header>
    <p class="-mt-4 mb-6 text-sm text-slate-600">{{ $report->institution_name }}</p>
    <livewire:report-editor :report="$report" />
</x-layouts.app>
