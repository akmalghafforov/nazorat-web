<div class="flex items-center gap-1">
    @foreach (['tg' => 'ТҶ', 'ru' => 'РУ'] as $code => $label)
        <form method="POST" action="{{ route('locale.switch', $code) }}">
            @csrf
            <button @class(['rounded px-2 py-1 text-xs', 'bg-slate-900 text-white' => app()->getLocale() === $code, 'text-slate-600 hover:bg-slate-100' => app()->getLocale() !== $code])>{{ $label }}</button>
        </form>
    @endforeach
</div>
