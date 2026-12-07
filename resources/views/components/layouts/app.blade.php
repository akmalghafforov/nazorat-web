<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ isset($title) ? $title.' · ' : '' }}{{ __('Nazorat') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="min-h-screen bg-slate-50 text-slate-900 antialiased">
@auth
<div class="flex min-h-screen">
    <aside class="hidden w-64 shrink-0 flex-col bg-slate-900 text-slate-200 md:flex">
        <div class="px-5 py-5">
            <a href="{{ route('dashboard') }}" class="block text-lg font-semibold text-white">{{ __('Nazorat') }}</a>
            <p class="mt-1 text-xs leading-snug text-slate-400">{{ __('Controlled substances reporting') }}</p>
        </div>
        <nav class="flex-1 space-y-1 px-3 text-sm">
            @php
                $u = auth()->user();
                $links = [['dashboard', __('Overview'), 'dashboard']];
                if ($u->isSupervisor()) {
                    $links[] = ['institutions.index', __('Institutions'), 'institutions.*'];
                } elseif ($u->institution_id) {
                    $links[] = ['institutions.show', __('My institution'), 'institutions.*', $u->institution_id];
                }
                $links[] = ['journal.index', __('Operations journal'), 'journal.*'];
                $links[] = ['stock', __('Stock'), 'stock'];
                $links[] = ['reports.index', __('Reports'), 'reports.*'];
                if ($u->isSupervisor()) {
                    $links[] = ['tracker', __('Submission tracker'), 'tracker'];
                    $links[] = ['summary', __('Regional summary'), 'summary'];
                }
                $links[] = ['substances.index', __('Substance catalogue'), 'substances.*'];
                if ($u->isSuperAdmin()) {
                    $links[] = ['users.index', __('Users'), 'users.*'];
                }
                if ($u->isSupervisor()) {
                    $links[] = ['audit', __('Audit log'), 'audit'];
                }
            @endphp
            @foreach ($links as $link)
                <a href="{{ route($link[0], $link[3] ?? []) }}"
                   @class(['block rounded-md px-3 py-2', 'bg-slate-700 text-white' => request()->routeIs($link[2]), 'hover:bg-slate-800' => ! request()->routeIs($link[2])])>
                    {{ $link[1] }}
                </a>
            @endforeach
        </nav>
        <div class="border-t border-slate-800 px-5 py-4 text-xs text-slate-400">
            <div class="font-medium text-slate-200">{{ $u->name }}</div>
            <div>{{ $u->primaryRole()?->label() }}</div>
        </div>
    </aside>

    <div class="flex min-w-0 flex-1 flex-col">
        <header class="flex items-center justify-between gap-4 border-b border-slate-200 bg-white px-6 py-3">
            <a href="{{ route('dashboard') }}" class="font-semibold md:hidden">{{ __('Nazorat') }}</a>
            <div class="hidden text-sm text-slate-500 md:block">{{ __('State Health and Social Protection Supervision Service · Sughd region') }}</div>
            <div class="flex items-center gap-3 text-sm">
                @include('partials.locale-switch')
                <a href="{{ route('help') }}" class="text-slate-600 hover:text-slate-900">{{ __('Help') }}</a>
                <a href="{{ route('profile.edit') }}" class="text-slate-600 hover:text-slate-900">{{ __('Profile') }}</a>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button class="text-slate-600 hover:text-slate-900">{{ __('Log out') }}</button>
                </form>
            </div>
        </header>
        <nav class="flex gap-3 overflow-x-auto border-b border-slate-200 bg-white px-6 py-2 text-sm md:hidden">
            @foreach ($links as $link)
                <a href="{{ route($link[0], $link[3] ?? []) }}" class="whitespace-nowrap text-slate-700">{{ $link[1] }}</a>
            @endforeach
        </nav>

        <main class="mx-auto w-full max-w-7xl flex-1 px-6 py-6">
            @if (session('status') && ! request()->routeIs('reports.edit'))
                <div class="mb-4 rounded-md border border-emerald-200 bg-emerald-50 px-4 py-2 text-sm text-emerald-800">{{ session('status') }}</div>
            @endif
            {{ $slot }}
        </main>
    </div>
</div>
@else
    {{ $slot }}
@endauth
@livewireScripts
</body>
</html>
