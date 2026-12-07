<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Models\Institution;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', User::class);

        $users = User::with(['roles', 'institution'])
            ->when($request->query('q'), fn ($q, $term) => $q->where(
                fn ($w) => $w->where('name', 'ilike', "%{$term}%")->orWhere('email', 'ilike', "%{$term}%")
            ))
            ->orderBy('name')
            ->paginate(25)
            ->withQueryString();

        return view('users.index', ['users' => $users]);
    }

    public function create(): View
    {
        $this->authorize('create', User::class);

        return view('users.form', $this->formData(new User(['is_active' => true])));
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', User::class);

        [$data, $role] = $this->validated($request);
        $user = User::create($data);
        $user->syncRoles([$role]);

        return redirect()->route('users.index')->with('status', __('Saved.'));
    }

    public function edit(User $user): View
    {
        $this->authorize('update', $user);

        return view('users.form', $this->formData($user));
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $this->authorize('update', $user);

        [$data, $role] = $this->validated($request, $user);
        if (blank($data['password'] ?? null)) {
            unset($data['password']);
        }
        if ($user->is($request->user())) {
            // Never let an administrator lock themselves out.
            $data['is_active'] = true;
            $role = Role::SuperAdmin->value;
        }
        $user->update($data);
        $user->syncRoles([$role]);

        return redirect()->route('users.index')->with('status', __('Saved.'));
    }

    private function validated(Request $request, ?User $user = null): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'position' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:64'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users')->ignore($user)],
            'role' => ['required', Rule::enum(Role::class)],
            'institution_id' => [
                Rule::requiredIf(fn () => Role::tryFrom((string) $request->input('role'))?->isInstitutionRole()),
                'nullable', 'exists:institutions,id',
            ],
            'password' => [$user ? 'nullable' : 'required', 'confirmed', Password::min(12)->letters()->numbers()],
        ]);

        $role = $data['role'];
        unset($data['role']);
        if (! Role::from($role)->isInstitutionRole()) {
            $data['institution_id'] = null;
        }
        $data['is_active'] = $request->boolean('is_active');

        return [$data, $role];
    }

    private function formData(User $user): array
    {
        return [
            'user' => $user,
            'roles' => Role::options(),
            'institutions' => Institution::where('is_active', true)->orderBy('name')->get(),
        ];
    }
}
