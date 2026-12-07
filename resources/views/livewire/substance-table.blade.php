<div>
    <div class="mb-4 grid gap-3 md:grid-cols-3">
        <input type="search" aria-label="{{ __('Search by name or INN') }}" wire:model.live.debounce.300ms="search" placeholder="{{ __('Search by name or INN') }}"
               class="rounded-md border border-slate-300 px-3 py-2 text-sm md:col-span-2">
        <select wire:model.live="category" aria-label="{{ __('Group') }}" class="rounded-md border border-slate-300 bg-white px-3 py-2 text-sm">
            <option value="">{{ __('All groups') }}</option>
            @foreach ($categories as $key => $label)<option value="{{ $key }}">{{ $label }}</option>@endforeach
        </select>
    </div>

    <div class="overflow-x-auto rounded-lg border border-slate-200 bg-white shadow-sm">
        <table class="min-w-full divide-y divide-slate-200 text-sm">
            <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                <tr>
                    <th class="px-4 py-3">{{ __('Name') }}</th>
                    <th class="px-4 py-3">{{ __('Group') }}</th>
                    <th class="px-4 py-3">{{ __('Dosage form') }}</th>
                    <th class="px-4 py-3">{{ __('Unit') }}</th>
                    <th class="px-4 py-3">{{ __('Pure substance per unit') }}</th>
                    <th class="px-4 py-3"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($substances as $substance)
                    <tr wire:key="s-{{ $substance->id }}" @class(['opacity-50' => ! $substance->is_active])>
                        <td class="px-4 py-2">
                            <div class="font-medium">{{ $substance->name }} {{ $substance->strength }}</div>
                            @if ($substance->inn)<div class="text-xs text-slate-500">{{ $substance->inn }}</div>@endif
                        </td>
                        <td class="px-4 py-2 text-slate-600">{{ $substance->category->label() }}</td>
                        <td class="px-4 py-2 text-slate-600">{{ $substance->dosage_form }}</td>
                        <td class="px-4 py-2 text-slate-600">{{ $substance->unit }}</td>
                        <td class="px-4 py-2 text-slate-600">{{ $substance->pure_per_unit !== null ? rtrim(rtrim($substance->pure_per_unit, '0'), '.').' '.$substance->pure_unit : '—' }}</td>
                        <td class="px-4 py-2 text-right">
                            @can('update', $substance)
                                <a href="{{ route('substances.edit', $substance) }}" class="text-sky-700 hover:underline">{{ __('Edit') }}</a>
                            @endcan
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-4 py-8 text-center text-slate-500">
                        @if ($search !== '' || $category !== '')
                            {{ __('Nothing found.') }}
                        @else
                            <p>{{ __('The catalogue is empty. Add the substances from the official national lists.') }}</p>
                            @can('create', App\Models\Substance::class)
                                <x-button class="mt-3" :href="route('substances.create')">+ {{ __('Add substance') }}</x-button>
                            @endcan
                        @endif
                    </td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $substances->links() }}</div>
</div>
