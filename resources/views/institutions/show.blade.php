<x-layouts.app :title="$institution->displayName()">
    <x-page-header :title="$institution->displayName()">
        @can('update', $institution)
            <x-button variant="secondary" :href="route('institutions.edit', $institution)">{{ __('Edit') }}</x-button>
        @endcan
    </x-page-header>

    @php
        $rows = [
            __('Type') => $institution->type->label(),
            __('Network') => $institution->network,
            __('Branch no.') => $institution->branch_no,
            __('District / city') => $institution->district?->name,
            __('Address') => $institution->address,
            __('Phone') => $institution->phone,
            __('Fax') => $institution->fax,
            __('Email') => $institution->email,
            __('Licence no.') => $institution->license_number,
            __('Licence valid') => $institution->license_from || $institution->license_to
                ? ($institution->license_from?->format('d.m.Y') ?? '…').' — '.($institution->license_to?->format('d.m.Y') ?? '…') : null,
            __('Head of institution') => $institution->head_name,
            __('Responsible for reporting') => trim(($institution->responsible_position ? $institution->responsible_position.', ' : '').($institution->responsible_name ?? '')) ?: null,
            __('Responsible person phone') => $institution->responsible_phone,
            __('Status') => $institution->is_active ? __('Active') : __('Inactive'),
        ];
    @endphp

    <div class="grid gap-6 lg:grid-cols-3">
        <x-card class="lg:col-span-2">
            <h2 class="mb-3 font-semibold">{{ __('Requisites for report forms') }}</h2>
            <dl class="divide-y divide-slate-100 text-sm">
                @foreach ($rows as $label => $value)
                    <div class="grid grid-cols-3 gap-4 py-2">
                        <dt class="text-slate-500">{{ $label }}</dt>
                        <dd class="col-span-2">{!! filled($value) ? e($value) : '<span class="text-amber-600">'.e(__('Not entered')).'</span>' !!}</dd>
                    </div>
                @endforeach
            </dl>
        </x-card>
        <x-card>
            <h2 class="mb-3 font-semibold">{{ __('Users') }}</h2>
            @forelse ($institution->users as $member)
                <div class="border-t border-slate-100 py-2 text-sm first:border-0">
                    <div>{{ $member->name }}</div>
                    <div class="text-xs text-slate-500">{{ $member->email }}</div>
                </div>
            @empty
                <p class="text-sm text-slate-500">{{ __('No users yet.') }}</p>
            @endforelse
        </x-card>
    </div>
</x-layouts.app>
