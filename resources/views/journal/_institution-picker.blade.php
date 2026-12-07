@if ($institutions->isNotEmpty())
    <form method="GET" class="mb-4 flex flex-wrap gap-3">
        <x-search-select name="institution" class="w-full md:w-[32rem]" :options="$institutions->mapWithKeys(fn ($i) => [$i->id => $i->displayName()])" :value="$institution?->id" :placeholder="__('Choose an institution')" data-autosubmit />
        <noscript><x-button>{{ __('Filter') }}</x-button></noscript>
    </form>
@endif
