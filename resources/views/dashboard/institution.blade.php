<x-layouts.app :title="__('Overview')">
    <x-page-header :title="__('Overview')" />
    @if ($institution)
        <x-card>
            <div class="text-sm text-slate-500">{{ $institution->type->label() }}</div>
            <div class="mt-1 text-xl font-semibold">{{ $institution->displayName() }}</div>
            <div class="mt-4 flex flex-wrap gap-2">
                @can('create', App\Models\Operation::class)
                    <x-button :href="route('journal.create')">+ {{ __('Operation') }}</x-button>
                @endcan
                <x-button variant="secondary" :href="route('stock')">{{ __('Stock') }}</x-button>
                <x-button variant="secondary" :href="route('reports.create')">+ {{ __('New report') }}</x-button>
                <x-button variant="secondary" :href="route('reports.index')">{{ __('Reports') }}</x-button>
                <x-button variant="secondary" :href="route('institutions.show', $institution)">{{ __('Institution details') }}</x-button>
            </div>
        </x-card>
        @if (! $institution->license_number || ! $institution->email || ! $institution->head_name)
            <x-card class="mt-4 border-amber-200 bg-amber-50">
                <p class="text-sm text-amber-900">{{ __('Some requisites printed on report forms are missing. Ask your institution head or the supervision service to fill them in.') }}</p>
            </x-card>
        @endif
        @foreach ($returned as $report)
            <a href="{{ route('reports.edit', $report) }}" class="mt-4 block rounded-lg border border-amber-200 bg-amber-50 px-5 py-3 text-sm text-amber-900 hover:bg-amber-100">
                <span class="font-medium">{{ __('Returned for correction') }}:</span> {{ $report->title() }}
                @if ($report->review_comment)<div class="mt-1 text-amber-800">{{ $report->review_comment }}</div>@endif
            </a>
        @endforeach
        @if ($recent->isNotEmpty())
            <x-card class="mt-4">
                <h2 class="mb-3 font-semibold">{{ __('Reports') }}</h2>
                @foreach ($recent as $report)
                    <div class="flex justify-between gap-4 border-t border-slate-100 py-2 text-sm first:border-0">
                        <a href="{{ route('reports.show', $report) }}" class="text-sky-700 hover:underline">{{ $report->title() }}</a>
                        <span class="rounded-full px-2 py-0.5 text-xs font-medium {{ $report->status->badgeClasses() }}">{{ $report->status->label() }}</span>
                    </div>
                @endforeach
            </x-card>
        @endif
    @else
        <x-card><p class="text-sm text-slate-600">{{ __('Your account is not linked to an institution yet. Contact the supervision service.') }}</p></x-card>
    @endif
</x-layouts.app>
