<div>
    <div class="mb-4 grid gap-3 md:grid-cols-4">
        <input type="search" wire:model.live.debounce.300ms="search" placeholder="{{ __('Search by name, licence, address') }}"
               class="rounded-md border border-slate-300 px-3 py-2 text-sm md:col-span-2">
        <select wire:model.live="type" class="rounded-md border border-slate-300 bg-white px-3 py-2 text-sm">
            <option value="">{{ __('All types') }}</option>
            @foreach ($types as $key => $label)<option value="{{ $key }}">{{ $label }}</option>@endforeach
        </select>
        <select wire:model.live="district" class="rounded-md border border-slate-300 bg-white px-3 py-2 text-sm">
            <option value="">{{ __('All districts') }}</option>
            <option value="none">{{ __('Not specified') }}</option>
            @foreach ($districts as $id => $name)<option value="{{ $id }}">{{ $name }}</option>@endforeach
        </select>
    </div>
    <label class="mb-3 inline-flex items-center gap-2 text-sm text-slate-600">
        <input type="checkbox" wire:model.live="inactive" class="rounded border-slate-300"> {{ __('Show inactive') }}
    </label>

    <div class="overflow-x-auto rounded-lg border border-slate-200 bg-white shadow-sm">
        <table class="min-w-full divide-y divide-slate-200 text-sm">
            <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                <tr>
                    <th class="px-4 py-3">{{ __('Name') }}</th>
                    <th class="px-4 py-3">{{ __('Type') }}</th>
                    <th class="px-4 py-3">{{ __('District / city') }}</th>
                    <th class="px-4 py-3">{{ __('Licence') }}</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($institutions as $institution)
                    <tr wire:key="i-{{ $institution->id }}" @class(['opacity-50' => ! $institution->is_active])>
                        <td class="px-4 py-2">
                            <a href="{{ route('institutions.show', $institution) }}" class="text-sky-700 hover:underline">{{ $institution->displayName() }}</a>
                        </td>
                        <td class="px-4 py-2 text-slate-600">{{ $institution->type->label() }}</td>
                        <td class="px-4 py-2 text-slate-600">{{ $institution->district?->name ?? '—' }}</td>
                        <td class="px-4 py-2">
                            @if ($institution->license_number)
                                <span @class(['text-red-600' => $institution->licenseExpired()])>№ {{ $institution->license_number }}</span>
                            @else
                                <span class="text-amber-600">{{ __('Not entered') }}</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="px-4 py-6 text-center text-slate-500">{{ __('Nothing found.') }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $institutions->links() }}</div>
</div>
