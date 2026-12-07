<x-layouts.app :title="__('Reports')">
    <x-page-header :title="__('Reports')">
        @can('create', App\Models\Report::class)
            <x-button :href="route('reports.create')">+ {{ __('New report') }}</x-button>
        @endcan
    </x-page-header>

    @php($supervisor = auth()->user()->isSupervisor())
    @if (! $supervisor && auth()->user()->institution)
        <p class="-mt-4 mb-4 text-sm text-slate-600">{{ auth()->user()->institution->displayName() }}</p>
    @endif
    <form class="mb-2 grid gap-3 sm:grid-cols-2 md:grid-cols-6" method="GET">
        @if ($institutions->isNotEmpty())
            <x-search-select name="institution" class="md:col-span-2" :options="$institutions->mapWithKeys(fn ($i) => [$i->id => $i->displayName()])" :value="$filters['institution'] ?? null" :placeholder="__('All institutions')" data-autosubmit />
        @endif
        @foreach ([
            'form' => [__('All forms'), App\Enums\ReportForm::options()],
            'year' => [__('All years'), $years],
            'period' => [__('All periods'), App\Enums\ReportPeriod::options()],
            'status' => [__('All statuses'), App\Enums\ReportStatus::options()],
        ] as $name => [$placeholder, $options])
            <select name="{{ $name }}" aria-label="{{ $placeholder }}" class="rounded-md border border-slate-300 bg-white px-3 py-2 text-sm" data-autosubmit>
                <option value="">{{ $placeholder }}</option>
                @foreach ($options as $key => $label)
                    <option value="{{ $key }}" @selected((string) ($filters[$name] ?? '') === (string) $key)>{{ $label }}</option>
                @endforeach
            </select>
        @endforeach
        <noscript><x-button>{{ __('Filter') }}</x-button></noscript>
    </form>
    <div class="mb-4 flex items-center gap-3 text-xs text-slate-500">
        <span>{{ __('Found: :count', ['count' => $reports->total()]) }}</span>
        @if (array_filter($filters))
            <a href="{{ route('reports.index') }}" class="text-sm text-sky-700 hover:underline">{{ __('Reset filters') }}</a>
        @endif
    </div>

    <div class="overflow-x-auto rounded-lg border border-slate-200 bg-white shadow-sm">
        <table class="min-w-full divide-y divide-slate-200 text-sm">
            <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                <tr>
                    @if ($supervisor)<th class="px-4 py-3">{{ __('Institution') }}</th>@endif
                    <th class="px-4 py-3">{{ __('Report form') }}</th>
                    <th class="px-4 py-3">{{ __('Year') }}</th>
                    <th class="px-4 py-3">{{ __('Period') }}</th>
                    <th class="px-4 py-3 text-right">{{ __('Rows') }}</th>
                    <th class="px-4 py-3">{{ __('Status') }}</th>
                    <th class="px-4 py-3">{{ __('Updated') }}</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($reports as $report)
                    <tr>
                        @if ($supervisor)
                            <td class="px-4 py-2"><a href="{{ route('reports.show', $report) }}" class="text-sky-700 hover:underline">{{ $report->institution_name }}</a></td>
                            <td class="px-4 py-2">{{ $report->form->label() }}</td>
                        @else
                            <td class="px-4 py-2"><a href="{{ route('reports.show', $report) }}" class="text-sky-700 hover:underline">{{ $report->form->label() }}</a></td>
                        @endif
                        <td class="px-4 py-2">{{ $report->year }}</td>
                        <td class="px-4 py-2">{{ $report->period_months->label() }}</td>
                        <td class="px-4 py-2 text-right tabular-nums">{{ $report->rows_count }}</td>
                        <td class="px-4 py-2"><span class="rounded-full px-2 py-0.5 text-xs font-medium {{ $report->status->badgeClasses() }}">{{ $report->status->label() }}</span></td>
                        <td class="px-4 py-2 text-slate-600">{{ $report->updated_at->format('d.m.Y H:i') }}</td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="px-4 py-8 text-center text-slate-500">
                        @if (array_filter($filters))
                            {{ __('No reports match these filters.') }} <a href="{{ route('reports.index') }}" class="text-sky-700 hover:underline">{{ __('Reset filters') }}</a>
                        @else
                            <p>{{ __('No reports yet.') }}</p>
                            @can('create', App\Models\Report::class)
                                <x-button class="mt-3" :href="route('reports.create')">+ {{ __('New report') }}</x-button>
                            @endcan
                        @endif
                    </td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $reports->links() }}</div>
</x-layouts.app>
