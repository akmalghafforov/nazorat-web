<x-layouts.app :title="__('Reports')">
    <x-page-header :title="__('Reports')">
        @can('create', App\Models\Report::class)
            <x-button :href="route('reports.create')">+ {{ __('New report') }}</x-button>
        @endcan
    </x-page-header>

    <form class="mb-4 grid gap-3 md:grid-cols-6" method="GET">
        @if ($institutions->isNotEmpty())
            <select name="institution" class="rounded-md border border-slate-300 bg-white px-3 py-2 text-sm md:col-span-2">
                <option value="">{{ __('All institutions') }}</option>
                @foreach ($institutions as $institution)
                    <option value="{{ $institution->id }}" @selected(($filters['institution'] ?? null) == $institution->id)>{{ $institution->displayName() }}</option>
                @endforeach
            </select>
        @endif
        @foreach ([
            'form' => [__('All forms'), App\Enums\ReportForm::options()],
            'year' => [__('All years'), $years],
            'period' => [__('All periods'), App\Enums\ReportPeriod::options()],
            'status' => [__('All statuses'), App\Enums\ReportStatus::options()],
        ] as $name => [$placeholder, $options])
            <select name="{{ $name }}" class="rounded-md border border-slate-300 bg-white px-3 py-2 text-sm" onchange="this.form.submit()">
                <option value="">{{ $placeholder }}</option>
                @foreach ($options as $key => $label)
                    <option value="{{ $key }}" @selected((string) ($filters[$name] ?? '') === (string) $key)>{{ $label }}</option>
                @endforeach
            </select>
        @endforeach
        @if ($institutions->isNotEmpty())
            <noscript><x-button>{{ __('Filter') }}</x-button></noscript>
        @endif
    </form>
    @if ($institutions->isNotEmpty())
        <script>document.querySelector('select[name=institution]')?.addEventListener('change', e => e.target.form.submit());</script>
    @endif

    <div class="overflow-x-auto rounded-lg border border-slate-200 bg-white shadow-sm">
        <table class="min-w-full divide-y divide-slate-200 text-sm">
            <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                <tr>
                    <th class="px-4 py-3">{{ __('Institution') }}</th>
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
                        <td class="px-4 py-2"><a href="{{ route('reports.show', $report) }}" class="text-sky-700 hover:underline">{{ $report->institution_name }}</a></td>
                        <td class="px-4 py-2">{{ $report->form->label() }}</td>
                        <td class="px-4 py-2">{{ $report->year }}</td>
                        <td class="px-4 py-2">{{ $report->period_months->label() }}</td>
                        <td class="px-4 py-2 text-right tabular-nums">{{ $report->rows_count }}</td>
                        <td class="px-4 py-2"><span class="rounded-full px-2 py-0.5 text-xs font-medium {{ $report->status->badgeClasses() }}">{{ $report->status->label() }}</span></td>
                        <td class="px-4 py-2 text-slate-600">{{ $report->updated_at->format('d.m.Y H:i') }}</td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="px-4 py-6 text-center text-slate-500">{{ __('No reports yet.') }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $reports->links() }}</div>
</x-layouts.app>
