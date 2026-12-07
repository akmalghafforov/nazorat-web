<x-layouts.app :title="$report->title()">
    <x-back-link :href="route('reports.show', $report)">{{ __('Report') }}</x-back-link>
    <x-page-header :title="$report->title()">
        @if (App\Models\Operation::where('institution_id', $report->institution_id)->exists())
            <form method="POST" action="{{ route('reports.fill', $report) }}" data-confirm="{{ __('Replace all rows with totals from the operations journal?') }}" class="flex flex-col items-end gap-1">
                @csrf
                <x-button variant="secondary" title="{{ __('Replaces every row below with the totals of the operations journal for this period.') }}">{{ __('Fill from journal') }}</x-button>
                <span class="text-xs text-slate-500">{{ __('Replaces all rows') }}</span>
            </form>
        @endif
    </x-page-header>
    <p class="-mt-4 mb-6 text-sm text-slate-600">{{ $report->institution_name }}</p>
    <livewire:report-editor :report="$report" />
</x-layouts.app>
