<x-layouts.app :title="__('Submission tracker')">
    <x-page-header :title="__('Submission tracker')">
        <x-button variant="secondary" :href="request()->fullUrlWithQuery(['export' => 'xlsx'])">Excel</x-button>
    </x-page-header>

    @include('oversight._filters', ['extra' => array_filter(['show' => $show])])

    <div class="mb-4 grid gap-4 sm:grid-cols-4">
        <x-card>
            <div class="text-xs text-slate-500">{{ __('Institutions') }}</div>
            <div class="mt-1 text-2xl font-semibold">{{ $totals['institutions'] }}</div>
        </x-card>
        @foreach (App\Enums\ReportForm::cases() as $f)
            <x-card>
                <div class="text-xs text-slate-500">{{ $f->label() }} · {{ __('received') }}</div>
                <div class="mt-1 text-2xl font-semibold">{{ $totals[$f->value] }}
                    @if ($f === App\Enums\ReportForm::Usage)
                        <span class="text-base font-normal text-slate-500">/ {{ $totals['institutions'] }}</span>
                    @endif
                </div>
            </x-card>
        @endforeach
    </div>

    <div x-data="{ q: '' }">
    <div class="mb-3 flex flex-wrap items-center gap-2 text-sm">
        @foreach (['' => __('All'), 'missing' => __('Usage report not received'), 'pending' => __('Waiting for review')] as $key => $label)
            <a href="{{ request()->fullUrlWithQuery(['show' => $key ?: null]) }}"
               @if (($show ?? '') === $key) aria-current="true" @endif
               @class(['rounded-full px-3 py-1', 'bg-slate-900 text-white' => ($show ?? '') === $key, 'bg-white text-slate-700 ring-1 ring-slate-200 hover:bg-slate-50' => ($show ?? '') !== $key])>{{ $label }}</a>
        @endforeach
        <input type="search" x-model="q" placeholder="{{ __('Find an institution') }}" aria-label="{{ __('Find an institution') }}"
               class="ml-auto w-full rounded-md border border-slate-300 px-3 py-1.5 text-sm sm:w-72">
    </div>
    <p class="mb-2 text-xs text-slate-500">{{ __('Institutions shown: :count', ['count' => $rows->count()]) }} · {{ $period->label() }} {{ $year }}</p>

    <div class="max-h-[75vh] overflow-auto rounded-lg border border-slate-200 bg-white shadow-sm">
        <table class="min-w-full divide-y divide-slate-200 text-sm">
            <thead class="sticky top-0 z-10 bg-slate-50 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                <tr>
                    <th class="px-4 py-3">{{ __('Institution') }}</th>
                    <th class="px-4 py-3">{{ __('District / city') }}</th>
                    @foreach (App\Enums\ReportForm::cases() as $f)<th class="px-4 py-3">{{ $f->label() }}</th>@endforeach
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($rows as $row)
                    <tr data-search="{{ $row['institution']->displayName() }} {{ $row['institution']->district?->name }}" x-show="!q || matchesSearch($el.dataset.search, q)">
                        <td class="px-4 py-2">
                            <a href="{{ route('institutions.show', $row['institution']) }}" class="text-sky-700 hover:underline">{{ $row['institution']->displayName() }}</a>
                            <div class="text-xs text-slate-500">{{ $row['institution']->type->label() }}</div>
                        </td>
                        <td class="px-4 py-2 text-slate-600">{{ $row['institution']->district?->name ?? '—' }}</td>
                        @foreach (App\Enums\ReportForm::cases() as $f)
                            @php($r = $row['reports'][$f->value])
                            <td class="px-4 py-2">
                                @if ($r)
                                    <a href="{{ route('reports.show', $r) }}" class="rounded-full px-2 py-0.5 text-xs font-medium {{ $r->status->badgeClasses() }}">{{ $r->status->label() }}</a>
                                @else
                                    <span class="whitespace-nowrap text-xs text-slate-400">{{ __('Not started') }}</span>
                                @endif
                            </td>
                        @endforeach
                    </tr>
                @empty
                    <tr><td colspan="5" class="px-4 py-6 text-center text-slate-500">{{ __('Nothing found.') }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    </div>
</x-layouts.app>
