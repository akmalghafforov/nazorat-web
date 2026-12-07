<x-layouts.app :title="__('New report')">
    <x-page-header :title="__('New report')" />
    <form method="POST" action="{{ route('reports.store') }}" class="max-w-xl space-y-6">
        @csrf
        <x-card>
            <div class="space-y-4">
                @if ($institutions->isNotEmpty())
                    <div>
                        <label for="institution_id" class="block text-sm font-medium text-slate-700">{{ __('Institution') }} <span class="text-red-600">*</span></label>
                        <select id="institution_id" name="institution_id" required class="mt-1 block w-full rounded-md border border-slate-300 bg-white px-3 py-2 text-sm">
                            <option value="">—</option>
                            @foreach ($institutions as $institution)
                                <option value="{{ $institution->id }}" @selected(old('institution_id') == $institution->id)>{{ $institution->displayName() }}</option>
                            @endforeach
                        </select>
                        <p class="mt-1 text-xs text-slate-500">{{ __('For entering a paper report on behalf of an institution') }}</p>
                        @error('institution_id')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                    </div>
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
            <x-button>{{ __('Create') }}</x-button>
            <x-button variant="secondary" :href="route('reports.index')">{{ __('Cancel') }}</x-button>
        </div>
    </form>
</x-layouts.app>
