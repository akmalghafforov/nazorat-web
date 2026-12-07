<x-layouts.app :title="$user->exists ? __('Edit user') : __('Add user')">
    <x-back-link :href="route('users.index')">{{ __('Users') }}</x-back-link>
    <x-page-header :title="$user->exists ? __('Edit user') : __('Add user')" />

    <form data-submit-once x-data="{ role: @js(old('role', $user->primaryRole()?->value ?? '')), get needsInstitution() { return ['institution_head', 'institution_operator'].includes(this.role) } }" method="POST" action="{{ $user->exists ? route('users.update', $user) : route('users.store') }}" class="space-y-6">
        @csrf
        @if ($user->exists) @method('PUT') @endif
        <x-form-errors />
        <x-card>
            <div class="grid gap-4 md:grid-cols-2">
                <x-input name="name" :label="__('Full name')" :value="$user->name" required />
                <x-input name="email" type="email" :label="__('Email')" :value="$user->email" required />
                <x-input name="position" :label="__('Position')" :value="$user->position" />
                <x-input name="phone" type="tel" placeholder="+992 …" :label="__('Phone')" :value="$user->phone" />
                <x-select name="role" :label="__('Role')" :options="$roles" :value="$user->primaryRole()?->value" required x-model="role" />
                <div x-show="needsInstitution" x-cloak><x-search-select required-when="needsInstitution" name="institution_id" :label="__('Institution')" :options="$institutions->mapWithKeys(fn ($i) => [$i->id => $i->displayName()])" :value="$user->institution_id"
                    :hint="__('Required for institution head and operator')" /></div>
                <x-input name="password" type="password" :label="$user->exists ? __('New password (leave empty to keep)') : __('Password')" :required="! $user->exists" autocomplete="new-password" :hint="__('At least 12 characters, letters and numbers')" />
                <x-input name="password_confirmation" type="password" :label="__('Repeat password')" :required="! $user->exists" autocomplete="new-password" />
            </div>
            <div class="mt-4"><x-checkbox name="is_active" :label="__('Active')" :checked="$user->is_active" /></div>
        </x-card>
        <div class="flex gap-2">
            <x-button :data-busy="__('Saving…')">{{ __('Save') }}</x-button>
            <x-button variant="secondary" :href="route('users.index')">{{ __('Cancel') }}</x-button>
        </div>
    </form>
</x-layouts.app>
