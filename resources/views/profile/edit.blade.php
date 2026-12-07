<x-layouts.app :title="__('Profile')">
    <x-page-header :title="__('Profile')" />
    <div class="grid gap-6 lg:grid-cols-2">
        <x-card>
            <dl class="space-y-2 text-sm">
                <div><dt class="text-slate-500">{{ __('Full name') }}</dt><dd>{{ $user->name }}</dd></div>
                <div><dt class="text-slate-500">{{ __('Email') }}</dt><dd>{{ $user->email }}</dd></div>
                <div><dt class="text-slate-500">{{ __('Role') }}</dt><dd>{{ $user->primaryRole()?->label() }}</dd></div>
                @if ($user->institution)
                    <div><dt class="text-slate-500">{{ __('Institution') }}</dt><dd>{{ $user->institution->displayName() }}</dd></div>
                @endif
            </dl>
        </x-card>
        <x-card>
            <h2 class="mb-4 font-semibold">{{ __('Change password') }}</h2>
            <form method="POST" action="{{ route('profile.password') }}" class="space-y-4">
                @csrf @method('PUT')
                <x-input name="current_password" type="password" :label="__('Current password')" required autocomplete="current-password" />
                <x-input name="password" type="password" :label="__('New password')" required autocomplete="new-password" :hint="__('At least 12 characters, letters and numbers')" />
                <x-input name="password_confirmation" type="password" :label="__('Repeat password')" required autocomplete="new-password" />
                <x-button>{{ __('Save') }}</x-button>
            </form>
        </x-card>
    </div>
</x-layouts.app>
