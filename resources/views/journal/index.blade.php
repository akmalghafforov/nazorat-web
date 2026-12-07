@php use App\Support\Num; @endphp
<x-layouts.app :title="__('Operations journal')">
    <x-page-header :title="__('Operations journal')">
        @can('create', App\Models\Operation::class)
            <x-button :href="route('journal.create')">+ {{ __('Operation') }}</x-button>
        @endcan
        @if ($institution)
            <x-button variant="secondary" :href="route('stock', array_filter(['institution' => auth()->user()->isSupervisor() ? $institution->id : null]))">{{ __('Stock') }}</x-button>
        @endif
    </x-page-header>

    @include('journal._institution-picker')

    @if ($errors->any())
        <div role="alert" data-error-summary class="mb-4 rounded-md border border-red-200 bg-red-50 px-4 py-2 text-sm text-red-800">
            @foreach ($errors->all() as $message)<div>{{ $message }}</div>@endforeach
        </div>
    @endif

    @if ($institution)
        <form method="GET" class="mb-2 flex flex-wrap items-center gap-3">
            @if (auth()->user()->isSupervisor())<input type="hidden" name="institution" value="{{ $institution->id }}">@endif
            <input type="search" name="q" aria-label="{{ __('Search') }}" value="{{ $filters['q'] ?? '' }}" placeholder="{{ __('Item, prescription, patient code, organisation') }}" class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm md:w-80">
            <select name="type" aria-label="{{ __('Operation') }}" class="rounded-md border border-slate-300 bg-white px-3 py-2 text-sm">
                <option value="">{{ __('All operations') }}</option>
                @foreach (App\Enums\OperationType::options() as $k => $label)<option value="{{ $k }}" @selected(($filters['type'] ?? '') === $k)>{{ $label }}</option>@endforeach
            </select>
            <input type="date" name="from" aria-label="{{ __('From date') }}" title="{{ __('From date') }}" value="{{ $filters['from'] ?? '' }}" class="rounded-md border border-slate-300 px-3 py-2 text-sm">
            <input type="date" name="to" aria-label="{{ __('To date') }}" title="{{ __('To date') }}" value="{{ $filters['to'] ?? '' }}" class="rounded-md border border-slate-300 px-3 py-2 text-sm">
            <div class="flex items-center gap-3">
                <label class="inline-flex items-center gap-1 text-xs text-slate-600"><input type="checkbox" name="cancelled" value="1" @checked($filters['cancelled'] ?? false) class="rounded border-slate-300"> {{ __('Show cancelled') }}</label>
                <x-button variant="secondary">{{ __('Filter') }}</x-button>
            </div>
        </form>
        @php($filtered = array_filter(\Illuminate\Support\Arr::except($filters, ['institution'])))
        <div class="mb-4 flex items-center gap-3 text-xs text-slate-500">
            <span>{{ __('Found: :count', ['count' => $operations->total()]) }}</span>
            @if ($filtered)
                <a href="{{ route('journal.index', array_filter(['institution' => auth()->user()->isSupervisor() ? $institution->id : null])) }}" class="text-sm text-sky-700 hover:underline">{{ __('Reset filters') }}</a>
            @endif
        </div>

        <div class="overflow-x-auto rounded-lg border border-slate-200 bg-white shadow-sm">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                    <tr>
                        <th class="px-3 py-3">{{ __('Date') }}</th>
                        <th class="px-3 py-3">{{ __('Operation') }}</th>
                        <th class="px-3 py-3">{{ __('Item') }}</th>
                        <th class="px-3 py-3 text-right">{{ __('Quantity') }}</th>
                        <th class="px-3 py-3">{{ __('Details') }}</th>
                        <th class="px-3 py-3">{{ __('Recorded by') }}</th>
                        <th class="px-3 py-3"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 align-top">
                    @forelse ($operations as $op)
                        @php($sign = $op->type->sign())
                        <tr @class(['bg-red-50/40 text-slate-400 line-through decoration-slate-300' => $op->cancelled_at])>
                            <td class="whitespace-nowrap px-3 py-2">{{ $op->operation_date->format('d.m.Y') }}</td>
                            <td class="px-3 py-2">{{ $op->type->label() }}</td>
                            <td class="px-3 py-2">
                                <div>{{ $op->substance_name }}</div>
                                <div class="text-xs text-slate-500">{{ $op->dosage_form }} · {{ $op->category->label() }}</div>
                            </td>
                            <td @class(['whitespace-nowrap px-3 py-2 text-right tabular-nums', 'text-emerald-700' => $sign > 0 && ! $op->cancelled_at, 'text-red-700' => $sign < 0 && ! $op->cancelled_at])>
                                {{ $sign > 0 ? '+' : ($sign < 0 ? '−' : '') }}{{ Num::fmt($op->quantity) }} {{ $op->unit }}
                            </td>
                            <td class="px-3 py-2 text-xs text-slate-600">
                                @if ($op->counterparty)<div>{{ __('Organisation') }}: {{ $op->counterparty }}</div>@endif
                                @if ($op->patient_code)<div>{{ __('Patient / recipient code') }}: {{ $op->patient_code }}</div>@endif
                                @if ($op->prescription_no)<div>{{ __('Prescription no.') }}: {{ $op->prescription_no }}@if ($op->prescriber) · {{ $op->prescriber }}@endif</div>@endif
                                @if ($op->reason)<div>{{ __('Reason') }}: {{ $op->reason }}</div>@endif
                                @if ($op->country)<div>{{ __('Country') }}: {{ $op->country }}</div>@endif
                                @if ($op->pure_amount !== null)<div>{{ __('Pure substance') }}: {{ Num::fmt($op->pure_amount) }} {{ $op->pure_unit }}</div>@endif
                                @if ($op->attachment_path)<a href="{{ route('journal.attachment', $op) }}" class="text-sky-700 hover:underline">📎 {{ __('Prescription copy') }}</a>@endif
                                @if ($op->note)<div class="italic">{{ $op->note }}</div>@endif
                                @if ($op->cancelled_at)
                                    <div class="mt-1 no-underline text-red-700">{{ __('Cancelled') }} {{ $op->cancelled_at->format('d.m.Y') }} · {{ $op->canceller?->name }}: {{ $op->cancel_reason }}</div>
                                @endif
                            </td>
                            <td class="px-3 py-2 text-xs text-slate-500">{{ $op->author?->name }}<br>{{ $op->created_at->format('d.m.Y H:i') }}</td>
                            <td class="px-3 py-2">
                                @can('cancel', $op)
                                    <details class="text-xs">
                                        <summary class="cursor-pointer text-slate-500 hover:text-red-600">{{ __('Cancel') }}</summary>
                                        <form method="POST" action="{{ route('journal.cancel', $op) }}" class="mt-2 w-56 space-y-2" data-submit-once>
                                            @csrf
                                            <input name="cancel_reason" required maxlength="500" aria-label="{{ __('Reason for cancelling') }}" placeholder="{{ __('Reason for cancelling') }}" class="w-full rounded border border-slate-300 px-2 py-1">
                                            <button class="rounded bg-red-600 px-2 py-1 text-white">{{ __('Cancel entry') }}</button>
                                        </form>
                                    </details>
                                @endcan
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="px-4 py-8 text-center text-slate-500">
                            @if ($filtered)
                                {{ __('No operations match these filters.') }}
                            @else
                                <p>{{ __('No operations yet.') }}</p>
                                @can('create', App\Models\Operation::class)
                                    <x-button class="mt-3" :href="route('journal.create')">+ {{ __('Operation') }}</x-button>
                                @endcan
                            @endif
                        </td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-4">{{ $operations->links() }}</div>
    @endif
</x-layouts.app>
