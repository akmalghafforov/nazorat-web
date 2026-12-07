<x-layouts.app :title="__('Log in')">
    <div class="flex min-h-screen items-center justify-center px-4">
        <div class="w-full max-w-sm">
            <div class="mb-6 text-center">
                <h1 class="text-2xl font-semibold">{{ __('Nazorat') }}</h1>
                <p class="mt-1 text-sm text-slate-500">{{ __('Controlled substances reporting') }}</p>
            </div>
            <x-card>
                <form method="POST" action="{{ route('login') }}" class="space-y-4">
                    @csrf
                    <x-input name="email" type="email" :label="__('Email')" required autofocus autocomplete="username" />
                    <x-input name="password" type="password" :label="__('Password')" required autocomplete="current-password" />
                    <x-checkbox name="remember" :label="__('Remember me')" />
                    <x-button class="w-full justify-center">{{ __('Log in') }}</x-button>
                </form>
            </x-card>
            <div class="mt-4 flex justify-center">@include('partials.locale-switch')</div>
        </div>
    </div>
</x-layouts.app>
