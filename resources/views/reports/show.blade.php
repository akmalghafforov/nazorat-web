<x-layouts.app :title="$report->title()">
    <x-page-header :title="$report->title()">
        @can('update', $report)
            <x-button :href="route('reports.edit', $report)">{{ __('Edit') }}</x-button>
        @endcan
        <x-button variant="secondary" :href="route('reports.print', $report)" target="_blank">{{ __('Print preview') }}</x-button>
        <x-button variant="secondary" :href="route('reports.pdf', $report)">PDF</x-button>
    </x-page-header>

    <div class="mb-6 grid gap-4 md:grid-cols-4">
        <x-card>
            <div class="text-xs text-slate-500">{{ __('Institution') }}</div>
            <div class="mt-1 text-sm font-medium">{{ $report->institution_name }}</div>
        </x-card>
        <x-card>
            <div class="text-xs text-slate-500">{{ __('Status') }}</div>
            <div class="mt-1"><span class="rounded-full px-2 py-0.5 text-xs font-medium {{ $report->status->badgeClasses() }}">{{ $report->status->label() }}</span></div>
        </x-card>
        <x-card>
            <div class="text-xs text-slate-500">{{ __('Submitted') }}</div>
            <div class="mt-1 text-sm">{{ $report->submitted_at ? $report->submitted_at->format('d.m.Y H:i').' · '.$report->submitter?->name : '—' }}</div>
        </x-card>
        <x-card>
            <div class="text-xs text-slate-500">{{ __('Rows') }}</div>
            <div class="mt-1 text-sm">{{ $report->rows->count() }}</div>
        </x-card>
    </div>

    @if ($report->review_comment)
        <div class="mb-6 rounded-md border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900">
            <div class="font-medium">{{ __('Comment from the supervision service') }}</div>
            <div class="mt-1 whitespace-pre-line">{{ $report->review_comment }}</div>
        </div>
    @endif

    <div class="report-view overflow-x-auto rounded-lg border border-slate-200 bg-white p-4 shadow-sm">
        @include('reports.partials.table')
    </div>

    @can('delete', $report)
        <form method="POST" action="{{ route('reports.destroy', $report) }}" class="mt-8" onsubmit="return confirm(@js(__('Delete this draft report?')))">
            @csrf @method('DELETE')
            <x-button variant="danger">{{ __('Delete draft') }}</x-button>
        </form>
    @endcan
</x-layouts.app>
