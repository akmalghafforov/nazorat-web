<form method="GET" class="mb-4 grid items-end gap-3 sm:grid-cols-2 md:grid-cols-6">
    @foreach ($extra ?? [] as $name => $value)
        <input type="hidden" name="{{ $name }}" value="{{ $value }}">
    @endforeach
    <select name="year" aria-label="{{ __('Year') }}" class="rounded-md border border-slate-300 bg-white px-3 py-2 text-sm" data-autosubmit>
        @foreach ($years as $y)<option value="{{ $y }}" @selected($y === $year)>{{ $y }}</option>@endforeach
    </select>
    <select name="period" aria-label="{{ __('Period') }}" class="rounded-md border border-slate-300 bg-white px-3 py-2 text-sm" data-autosubmit>
        @foreach (App\Enums\ReportPeriod::options() as $k => $label)<option value="{{ $k }}" @selected($k === $period->value)>{{ $label }}</option>@endforeach
    </select>
    {{ $slot ?? '' }}
    <select name="type" aria-label="{{ __('Type') }}" class="rounded-md border border-slate-300 bg-white px-3 py-2 text-sm" data-autosubmit>
        <option value="">{{ __('All types') }}</option>
        @foreach ($types as $k => $label)<option value="{{ $k }}" @selected($k === $type)>{{ $label }}</option>@endforeach
    </select>
    <select name="district" aria-label="{{ __('District / city') }}" class="rounded-md border border-slate-300 bg-white px-3 py-2 text-sm" data-autosubmit>
        <option value="">{{ __('All districts') }}</option>
        @foreach ($districts as $id => $name)<option value="{{ $id }}" @selected($id === $district)>{{ $name }}</option>@endforeach
    </select>
    <noscript><x-button>{{ __('Filter') }}</x-button></noscript>
    @if ($type || $district)
        <a href="{{ request()->fullUrlWithQuery(['type' => null, 'district' => null]) }}" class="self-center text-sm text-sky-700 hover:underline">{{ __('Reset filters') }}</a>
    @endif
</form>
