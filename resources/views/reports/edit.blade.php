<x-layouts.app :title="$report->title()">
    <x-page-header :title="$report->title()">
        @if (App\Models\Operation::where('institution_id', $report->institution_id)->exists())
            <form method="POST" action="{{ route('reports.fill', $report) }}" onsubmit="return confirm(@js(__('Replace all rows with totals from the operations journal?')))">
                @csrf
                <x-button variant="secondary">{{ __('Fill from journal') }}</x-button>
            </form>
        @endif
        <x-button variant="secondary" :href="route('reports.show', $report)">{{ __('Back') }}</x-button>
    </x-page-header>
    <p class="-mt-4 mb-6 text-sm text-slate-600">{{ $report->institution_name }}</p>
    <livewire:report-editor :report="$report" />
</x-layouts.app>
