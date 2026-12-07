<x-layouts.app :title="__('New report')">
    <x-back-link :href="route('reports.index')">{{ __('Reports') }}</x-back-link>
    <x-page-header :title="__('New report')" />
    <form data-submit-once method="POST" action="{{ route('reports.store') }}" class="max-w-xl space-y-6">
        @csrf
        <x-form-errors />
        <x-card>
            <div class="space-y-4">
                @if ($institutions->isNotEmpty())
                    <x-search-select name="institution_id" :label="__('Institution')" :options="$institutions->mapWithKeys(fn ($i) => [$i->id => $i->displayName()])" required
                        :hint="__('For entering a paper report on behalf of an institution')" />
                @endif
                <x-select name="form" :label="__('Report form')" :options="App\Enums\ReportForm::options()" :value="request('form', 'usage')" required />
                <div class="grid grid-cols-2 gap-4">
                    <x-select name="year" :label="__('Year')" :options="$years" :value="$defaultPeriod[0]" required />
                    <x-select name="period" :label="__('Period')" :options="App\Enums\ReportPeriod::options()" :value="$defaultPeriod[1]" required />
                </div>
                <p class="text-xs text-slate-500">{{ __('Periods are cumulative from 1 January. For the Usage form, opening stock is carried over from last year\'s report.') }}</p>
            </div>
        </x-card>
        <div class="flex gap-2">
            <x-button :data-busy="__('Saving…')">{{ __('Create') }}</x-button>
            <x-button variant="secondary" :href="route('reports.index')">{{ __('Cancel') }}</x-button>
        </div>
    </form>
</x-layouts.app>
