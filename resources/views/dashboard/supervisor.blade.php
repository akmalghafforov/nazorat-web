<x-layouts.app :title="__('Overview')">
    <x-page-header :title="__('Overview')" />

    @if ($pendingReview)
        <a href="{{ route('reports.index', ['status' => 'submitted']) }}" class="mb-4 block rounded-lg border border-sky-200 bg-sky-50 px-5 py-3 text-sm text-sky-900 hover:bg-sky-100">
            {{ __(':count reports are waiting for review.', ['count' => $pendingReview]) }}
        </a>
    @endif

    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <a href="{{ route('institutions.index') }}" class="block rounded-lg border border-slate-200 bg-white p-5 shadow-sm hover:border-sky-300 hover:bg-sky-50/40">
            <div class="text-sm text-slate-500">{{ __('Active institutions') }}</div>
            <div class="mt-1 text-3xl font-semibold">{{ $total }}</div>
        </a>
        @foreach ($byType as $label => $count)
            @continue($count === 0)
            <x-card>
                <div class="text-sm text-slate-500">{{ $label }}</div>
                <div class="mt-1 text-3xl font-semibold">{{ $count }}</div>
            </x-card>
        @endforeach
        <x-card>
            <div class="text-sm text-slate-500">{{ __('Substances in catalogue') }}</div>
            <div class="mt-1 text-3xl font-semibold">{{ $substances }}</div>
        </x-card>
        <a href="{{ route('institutions.index', ['no_licence' => 1]) }}" class="block rounded-lg border border-slate-200 bg-white p-5 shadow-sm hover:border-sky-300 hover:bg-sky-50/40">
            <div class="text-sm text-slate-500">{{ __('Institutions without licence data') }}</div>
            <div class="mt-1 text-3xl font-semibold {{ $missingLicense ? 'text-amber-600' : '' }}">{{ $missingLicense }}</div>
            <div class="mt-1 text-xs text-sky-700">{{ __('Show list') }} →</div>
        </a>
    </div>

    <x-card class="mt-6">
        <div class="mb-3 flex items-center justify-between gap-3">
            <h2 class="font-semibold">{{ __('Recently submitted reports') }}</h2>
            <a href="{{ route('tracker') }}" class="text-sm text-sky-700 hover:underline">{{ __('Submission tracker') }} →</a>
        </div>
        @forelse ($recentReports as $report)
            <div class="flex flex-col justify-between gap-x-4 border-t border-slate-100 py-2 text-sm first:border-0 sm:flex-row">
                <a href="{{ route('reports.show', $report) }}" class="text-sky-700 hover:underline">{{ $report->institution_name }}</a>
                <span class="shrink-0 text-slate-600">{{ $report->title() }} · {{ $report->submitted_at->format('d.m.Y') }}</span>
            </div>
        @empty
            <p class="text-sm text-slate-500">{{ __('None.') }}</p>
        @endforelse
    </x-card>

    <x-card class="mt-6">
        <h2 class="mb-3 font-semibold">{{ __('Licences expiring within 60 days') }}</h2>
        @forelse ($expiring as $institution)
            <div class="flex justify-between border-t border-slate-100 py-2 text-sm first:border-0">
                <a href="{{ route('institutions.show', $institution) }}" class="text-sky-700 hover:underline">{{ $institution->displayName() }}</a>
                <span @class(['text-red-600' => $institution->licenseExpired()])>{{ $institution->license_to->format('d.m.Y') }}</span>
            </div>
        @empty
            <p class="text-sm text-slate-500">{{ __('None.') }}</p>
        @endforelse
    </x-card>
</x-layouts.app>
