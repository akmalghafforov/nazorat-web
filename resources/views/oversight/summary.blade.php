@php
    use App\Enums\ReportForm;
    use App\Support\Num;
@endphp
<x-layouts.app :title="__('Regional summary')">
    <x-page-header :title="__('Regional summary')">
        <x-button variant="secondary" :href="request()->fullUrlWithQuery(['export' => 'xlsx'])">Excel</x-button>
    </x-page-header>

    @include('oversight._filters', ['extra' => ['form' => $form->value, 'include_submitted' => $includeSubmitted ? 1 : 0]])

    <div class="mb-4 flex flex-wrap items-center gap-2 text-sm">
        @foreach (ReportForm::cases() as $f)
            <a href="{{ request()->fullUrlWithQuery(['form' => $f->value]) }}"
               @if ($f === $form) aria-current="true" @endif
               @class(['rounded-full px-3 py-1', 'bg-slate-900 text-white' => $f === $form, 'bg-white text-slate-700 ring-1 ring-slate-200' => $f !== $form])>{{ $f->label() }}</a>
        @endforeach
        <a href="{{ request()->fullUrlWithQuery(['include_submitted' => $includeSubmitted ? 0 : 1]) }}" role="switch" aria-checked="{{ $includeSubmitted ? 'true' : 'false' }}"
           class="inline-flex items-center gap-2 text-slate-700 sm:ml-4">
            <span @class(['relative inline-flex h-5 w-9 shrink-0 rounded-full transition', 'bg-sky-700' => $includeSubmitted, 'bg-slate-300' => ! $includeSubmitted])>
                <span @class(['absolute top-0.5 h-4 w-4 rounded-full bg-white shadow transition', 'left-4' => $includeSubmitted, 'left-0.5' => ! $includeSubmitted])></span>
            </span>
            {{ __('Include submitted reports not yet accepted') }}
        </a>
    </div>

    <div class="report-view overflow-x-auto rounded-lg border border-slate-200 bg-white p-4 shadow-sm">
        <table class="form-table">
            <thead>
                <tr>
                    <th class="c-no">№</th>
                    <th>{{ __('Name') }}</th>
                    <th>{{ __('Dosage form') }}</th>
                    <th>{{ __('Institutions') }}</th>
                    @if ($form === ReportForm::Usage)
                        <th>{{ __('Opening stock') }}</th><th>{{ __('Received') }}</th><th>{{ __('Used') }}</th><th>{{ __('Closing stock') }}</th>
                    @else
                        <th>{{ __('Quantity') }}</th><th>{{ __('Pure substance') }}</th>
                        @if ($form === ReportForm::Trade)<th>{{ __('From country') }}</th><th>{{ __('To country') }}</th>@endif
                    @endif
                </tr>
            </thead>
            <tbody>
                @php($cols = $form === ReportForm::Usage ? 8 : ($form === ReportForm::Trade ? 8 : 6))
                @foreach ($summary as $category => $rows)
                    <tr class="group"><td colspan="{{ $cols }}">{{ App\Enums\SubstanceCategory::from($category)->formHeading() }}</td></tr>
                    @forelse ($rows as $n => $r)
                        <tr>
                            <td class="c-no">{{ $n + 1 }}</td>
                            <td>{{ $r->substance_name }}</td>
                            <td>{{ $r->dosage_form }}</td>
                            <td class="num">{{ $r->institutions }}</td>
                            @if ($form === ReportForm::Usage)
                                <td class="num">{{ Num::fmt($r->opening_qty) }}</td>
                                <td class="num">{{ Num::fmt($r->received_qty) }}</td>
                                <td class="num">{{ Num::fmt($r->used_qty) }}</td>
                                <td class="num">{{ Num::fmt($r->closing_qty) }}</td>
                            @else
                                <td class="num">{{ Num::fmt($r->quantity) }}</td>
                                <td class="num">{{ $r->pure_amount !== null ? Num::fmt($r->pure_amount).' '.$r->pure_unit : '' }}</td>
                                @if ($form === ReportForm::Trade)<td>{{ $r->from_country }}</td><td>{{ $r->to_country }}</td>@endif
                            @endif
                        </tr>
                    @empty
                        <tr><td colspan="{{ $cols }}" class="text-center text-slate-400">—</td></tr>
                    @endforelse
                @endforeach
            </tbody>
        </table>
    </div>
    <p class="mt-3 text-xs text-slate-500">{{ __('Items are matched by name and dosage form. Pick items from the substance catalogue to keep totals accurate.') }}</p>
</x-layouts.app>
