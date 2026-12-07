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
                <a href="{{ route($link[0], $link[3] ?? []) }}" @if (request()->routeIs($link[2])) aria-current="page" @endif
                   @class(['block rounded-md px-3 py-2 focus:outline-none focus-visible:ring-2 focus-visible:ring-sky-400', 'bg-slate-700 text-white' => request()->routeIs($link[2]), 'hover:bg-slate-800' => ! request()->routeIs($link[2])])>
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
        <header class="flex items-center justify-between gap-3 border-b border-slate-200 bg-white px-4 py-3 md:px-6">
            <a href="{{ route('dashboard') }}" class="font-semibold md:hidden">{{ __('Nazorat') }}</a>
            <div class="hidden text-sm text-slate-500 lg:block">{{ __('State Health and Social Protection Supervision Service · Sughd region') }}</div>
            <div class="flex items-center gap-3 text-sm">
                @include('partials.locale-switch')
                <a href="{{ route('help') }}" @class(['hidden text-slate-600 hover:text-slate-900 sm:inline', 'font-medium text-slate-900' => request()->routeIs('help')])>{{ __('Help') }}</a>
                <a href="{{ route('profile.edit') }}" @class(['hidden text-slate-600 hover:text-slate-900 sm:inline', 'font-medium text-slate-900' => request()->routeIs('profile.*')])>{{ __('Profile') }}</a>
                <form method="POST" action="{{ route('logout') }}" class="hidden sm:block">
                    @csrf
                    <button class="text-slate-600 hover:text-slate-900">{{ __('Log out') }}</button>
                </form>
                {{-- Phones: the account links go under one menu so the bar never overflows. --}}
                <details class="relative sm:hidden">
                    <summary class="flex cursor-pointer list-none items-center rounded-md border border-slate-300 px-2 py-1 text-slate-700" aria-label="{{ __('Menu') }}">
                        <svg class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M2 4.75A.75.75 0 012.75 4h14.5a.75.75 0 010 1.5H2.75A.75.75 0 012 4.75zm0 5A.75.75 0 012.75 9h14.5a.75.75 0 010 1.5H2.75A.75.75 0 012 9.75zm0 5a.75.75 0 01.75-.75h14.5a.75.75 0 010 1.5H2.75a.75.75 0 01-.75-.75z" clip-rule="evenodd"/></svg>
                    </summary>
                    <div class="absolute right-0 z-40 mt-2 w-56 rounded-md border border-slate-200 bg-white py-1 shadow-lg">
                        <div class="border-b border-slate-100 px-4 py-2 text-xs text-slate-500">
                            <div class="font-medium text-slate-800">{{ $u->name }}</div>
                            <div>{{ $u->primaryRole()?->label() }}</div>
                        </div>
                        <a href="{{ route('help') }}" class="block px-4 py-2 text-slate-700 hover:bg-slate-50">{{ __('Help') }}</a>
                        <a href="{{ route('profile.edit') }}" class="block px-4 py-2 text-slate-700 hover:bg-slate-50">{{ __('Profile') }}</a>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button class="block w-full px-4 py-2 text-left text-slate-700 hover:bg-slate-50">{{ __('Log out') }}</button>
                        </form>
                    </div>
                </details>
            </div>
        </header>
        <nav data-mobile-nav class="flex gap-1 overflow-x-auto border-b border-slate-200 bg-white px-2 py-2 text-sm md:hidden">
            @foreach ($links as $link)
                <a href="{{ route($link[0], $link[3] ?? []) }}" @if (request()->routeIs($link[2])) aria-current="page" @endif
                   @class(['whitespace-nowrap rounded-md px-3 py-1.5', 'bg-slate-900 text-white' => request()->routeIs($link[2]), 'text-slate-700' => ! request()->routeIs($link[2])])>{{ $link[1] }}</a>
            @endforeach
        </nav>

        <main class="mx-auto w-full max-w-7xl flex-1 px-4 py-6 md:px-6">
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
