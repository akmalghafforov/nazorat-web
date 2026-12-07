@php use App\Support\Num; @endphp
<x-layouts.app :title="__('Stock')">
    <x-page-header :title="__('Stock')">
        @if ($institution)
            <x-button variant="secondary" :href="route('journal.index', array_filter(['institution' => auth()->user()->isSupervisor() ? $institution->id : null]))">{{ __('Operations journal') }}</x-button>
        @endif
    </x-page-header>

    @include('journal._institution-picker')

    @if ($institution)
        <form method="GET" class="mb-4 flex items-end gap-3">
            @if (auth()->user()->isSupervisor())<input type="hidden" name="institution" value="{{ $institution->id }}">@endif
            <div>
                <label class="block text-xs text-slate-500">{{ __('Stock as of') }}</label>
                <input type="date" name="as_of" value="{{ $asOf }}" class="rounded-md border border-slate-300 px-3 py-2 text-sm">
            </div>
            <x-button variant="secondary">{{ __('Show') }}</x-button>
        </form>

        <div class="overflow-x-auto rounded-lg border border-slate-200 bg-white shadow-sm">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                    <tr>
                        <th class="px-4 py-3">{{ __('Item') }}</th>
                        <th class="px-4 py-3">{{ __('Group') }}</th>
                        <th class="px-4 py-3 text-right">{{ __('Balance') }}</th>
                        <th class="px-4 py-3">{{ __('Last movement') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($stock as $s)
                        <tr>
                            <td class="px-4 py-2">{{ $s->substance_name }}<div class="text-xs text-slate-500">{{ $s->dosage_form }}</div></td>
                            <td class="px-4 py-2 text-slate-600">{{ App\Enums\SubstanceCategory::from($s->category)->label() }}</td>
                            <td @class(['px-4 py-2 text-right font-medium tabular-nums', 'text-slate-400' => (float) $s->balance == 0])>{{ Num::fmt($s->balance) }} {{ $s->unit }}</td>
                            <td class="px-4 py-2 text-slate-600">{{ \Illuminate\Support\Carbon::parse($s->last_movement)->format('d.m.Y') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="px-4 py-6 text-center text-slate-500">{{ __('No operations yet.') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    @endif
</x-layouts.app>
