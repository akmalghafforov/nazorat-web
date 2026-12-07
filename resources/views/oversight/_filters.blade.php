<form method="GET" class="mb-4 grid gap-3 md:grid-cols-6">
    @foreach ($extra ?? [] as $name => $value)
        <input type="hidden" name="{{ $name }}" value="{{ $value }}">
    @endforeach
    <select name="year" class="rounded-md border border-slate-300 bg-white px-3 py-2 text-sm" onchange="this.form.submit()">
        @foreach ($years as $y)<option value="{{ $y }}" @selected($y === $year)>{{ $y }}</option>@endforeach
    </select>
    <select name="period" class="rounded-md border border-slate-300 bg-white px-3 py-2 text-sm" onchange="this.form.submit()">
        @foreach (App\Enums\ReportPeriod::options() as $k => $label)<option value="{{ $k }}" @selected($k === $period->value)>{{ $label }}</option>@endforeach
    </select>
    {{ $slot ?? '' }}
    <select name="type" class="rounded-md border border-slate-300 bg-white px-3 py-2 text-sm" onchange="this.form.submit()">
        <option value="">{{ __('All types') }}</option>
        @foreach ($types as $k => $label)<option value="{{ $k }}" @selected($k === $type)>{{ $label }}</option>@endforeach
    </select>
    <select name="district" class="rounded-md border border-slate-300 bg-white px-3 py-2 text-sm" onchange="this.form.submit()">
        <option value="">{{ __('All districts') }}</option>
        @foreach ($districts as $id => $name)<option value="{{ $id }}" @selected($id === $district)>{{ $name }}</option>@endforeach
    </select>
    <noscript><x-button>{{ __('Filter') }}</x-button></noscript>
</form>
