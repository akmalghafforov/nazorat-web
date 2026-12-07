{{-- Shown at the top of a form that came back with validation errors; app.js scrolls it into view. --}}
@if ($errors->any())
    <div data-error-summary role="alert" {{ $attributes->merge(['class' => 'rounded-md border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800']) }}>
        <div class="font-medium">{{ __('Please correct the highlighted fields.') }}</div>
        @if ($errors->count() <= 5)
            <ul class="mt-1 list-disc pl-5">
                @foreach ($errors->all() as $message)<li>{{ $message }}</li>@endforeach
            </ul>
        @endif
        {{ $slot }}
    </div>
@endif
