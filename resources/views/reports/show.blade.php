<x-layouts.app :title="$report->title()">
    <x-page-header :title="$report->title()">
        @can('update', $report)
            <x-button :href="route('reports.edit', $report)">{{ __('Edit') }}</x-button>
        @endcan
        <x-button variant="secondary" :href="route('reports.print', $report)" target="_blank">{{ __('Print preview') }}</x-button>
        <x-button variant="secondary" :href="route('reports.pdf', $report)">PDF</x-button>
        <x-button variant="secondary" :href="route('reports.xlsx', $report)">Excel</x-button>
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
            <div class="text-xs text-slate-500">{{ __('Reviewed') }}</div>
            <div class="mt-1 text-sm">{{ $report->reviewed_at ? $report->reviewed_at->format('d.m.Y H:i').' · '.$report->reviewer?->name : '—' }}</div>
        </x-card>
    </div>

    @if ($report->review_comment)
        <div class="mb-6 rounded-md border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900">
            <div class="font-medium">{{ __('Comment from the supervision service') }}</div>
            <div class="mt-1 whitespace-pre-line">{{ $report->review_comment }}</div>
        </div>
    @endif

    @can('review', $report)
        <x-card class="mb-6 border-sky-200">
            <h2 class="mb-3 font-semibold">{{ __('Review') }}</h2>
            <form method="POST" class="space-y-3">
                @csrf
                <textarea name="comment" rows="3" class="block w-full rounded-md border border-slate-300 px-3 py-2 text-sm" placeholder="{{ __('Comment for the institution (required when returning)') }}">{{ old('comment') }}</textarea>
                @error('comment')<p class="text-sm text-red-600">{{ $message }}</p>@enderror
                <div class="flex flex-wrap gap-2">
                    <x-button formaction="{{ route('reports.accept', $report) }}">{{ __('Accept') }}</x-button>
                    <x-button variant="secondary" formaction="{{ route('reports.return', $report) }}">{{ __('Return for correction') }}</x-button>
                </div>
            </form>
        </x-card>
    @endcan
    @can('reopen', $report)
        <details class="mb-6 rounded-lg border border-slate-200 bg-white p-4 text-sm shadow-sm">
            <summary class="cursor-pointer font-medium">{{ __('Reopen this accepted report') }}</summary>
            <form method="POST" action="{{ route('reports.reopen', $report) }}" class="mt-3 space-y-3">
                @csrf
                <textarea name="comment" rows="2" required class="block w-full rounded-md border border-slate-300 px-3 py-2 text-sm" placeholder="{{ __('What needs to be corrected') }}"></textarea>
                <x-button variant="secondary">{{ __('Return for correction') }}</x-button>
            </form>
        </details>
    @endcan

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
