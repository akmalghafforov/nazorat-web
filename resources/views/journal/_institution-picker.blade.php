@if ($institutions->isNotEmpty())
    <form method="GET" class="mb-4 flex flex-wrap gap-3">
        <select name="institution" class="w-full rounded-md border border-slate-300 bg-white px-3 py-2 text-sm md:w-[32rem]" onchange="this.form.submit()">
            <option value="">{{ __('Choose an institution') }}</option>
            @foreach ($institutions as $i)
                <option value="{{ $i->id }}" @selected($institution?->id === $i->id)>{{ $i->displayName() }}</option>
            @endforeach
        </select>
        <noscript><x-button>{{ __('Filter') }}</x-button></noscript>
    </form>
@endif
