<x-layouts.app :title="$user->exists ? __('Edit user') : __('Add user')">
    <x-page-header :title="$user->exists ? __('Edit user') : __('Add user')" />

    <form method="POST" action="{{ $user->exists ? route('users.update', $user) : route('users.store') }}" class="space-y-6">
        @csrf
        @if ($user->exists) @method('PUT') @endif
        <x-card>
            <div class="grid gap-4 md:grid-cols-2">
                <x-input name="name" :label="__('Full name')" :value="$user->name" required />
                <x-input name="email" type="email" :label="__('Email')" :value="$user->email" required />
                <x-input name="position" :label="__('Position')" :value="$user->position" />
                <x-input name="phone" :label="__('Phone')" :value="$user->phone" />
                <x-select name="role" :label="__('Role')" :options="$roles" :value="$user->primaryRole()?->value" required />
                <div>
                    <label for="institution_id" class="block text-sm font-medium text-slate-700">{{ __('Institution') }}</label>
                    <select id="institution_id" name="institution_id" class="mt-1 block w-full rounded-md border border-slate-300 bg-white px-3 py-2 text-sm">
                        <option value="">—</option>
                        @foreach ($institutions as $institution)
                            <option value="{{ $institution->id }}" @selected((string) old('institution_id', $user->institution_id) === (string) $institution->id)>{{ $institution->displayName() }}</option>
                        @endforeach
                    </select>
                    <p class="mt-1 text-xs text-slate-500">{{ __('Required for institution head and operator') }}</p>
                    @error('institution_id')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                </div>
                <x-input name="password" type="password" :label="$user->exists ? __('New password (leave empty to keep)') : __('Password')" :required="! $user->exists" autocomplete="new-password" :hint="__('At least 12 characters, letters and numbers')" />
                <x-input name="password_confirmation" type="password" :label="__('Repeat password')" :required="! $user->exists" autocomplete="new-password" />
            </div>
            <div class="mt-4"><x-checkbox name="is_active" :label="__('Active')" :checked="$user->is_active" /></div>
        </x-card>
        <div class="flex gap-2">
            <x-button>{{ __('Save') }}</x-button>
            <x-button variant="secondary" :href="route('users.index')">{{ __('Cancel') }}</x-button>
        </div>
    </form>
</x-layouts.app>
