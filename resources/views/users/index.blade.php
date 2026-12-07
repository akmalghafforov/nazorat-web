<x-layouts.app :title="__('Users')">
    <x-page-header :title="__('Users')">
        <x-button :href="route('users.create')">+ {{ __('Add user') }}</x-button>
    </x-page-header>

    <form class="mb-4"><input type="search" aria-label="{{ __('Search by name or email') }}" name="q" value="{{ request('q') }}" placeholder="{{ __('Search by name or email') }}" class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm md:w-96"></form>

    <div class="overflow-x-auto rounded-lg border border-slate-200 bg-white shadow-sm">
        <table class="min-w-full divide-y divide-slate-200 text-sm">
            <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                <tr>
                    <th class="px-4 py-3">{{ __('Name') }}</th>
                    <th class="px-4 py-3">{{ __('Email') }}</th>
                    <th class="px-4 py-3">{{ __('Role') }}</th>
                    <th class="px-4 py-3">{{ __('Institution') }}</th>
                    <th class="px-4 py-3">{{ __('Last login') }}</th>
                    <th class="px-4 py-3"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($users as $user)
                    <tr @class(['opacity-50' => ! $user->is_active])>
                        <td class="px-4 py-2"><a href="{{ route('users.edit', $user) }}" class="text-sky-700 hover:underline">{{ $user->name }}</a>@unless ($user->is_active) <span class="ml-1 rounded bg-slate-100 px-1.5 py-0.5 text-xs text-slate-600">{{ __('Inactive') }}</span>@endunless</td>
                        <td class="px-4 py-2 text-slate-600">{{ $user->email }}</td>
                        <td class="px-4 py-2 text-slate-600">{{ $user->primaryRole()?->label() }}</td>
                        <td class="px-4 py-2 text-slate-600">{{ $user->institution?->displayName() ?? '—' }}</td>
                        <td class="px-4 py-2 text-slate-600">{{ $user->last_login_at?->format('d.m.Y H:i') ?? '—' }}</td>
                        <td class="px-4 py-2 text-right"><a href="{{ route('users.edit', $user) }}" class="text-sky-700 hover:underline">{{ __('Edit') }}</a></td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-4 py-6 text-center text-slate-500">{{ __('Nothing found.') }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $users->links() }}</div>
</x-layouts.app>
