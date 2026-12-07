<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Http\Requests\UserRequest;
use App\Models\Institution;
use App\Models\User;
use App\Services\UserSessions;
use App\Support\Like;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', User::class);

        $users = User::with(['roles', 'institution'])
            ->when(mb_substr($request->string('q')->trim()->value(), 0, 100), fn ($q, $term) => $q->where(
                fn ($w) => $w->where('name', 'ilike', Like::contains($term))->orWhere('email', 'ilike', Like::contains($term))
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

    public function store(UserRequest $request): RedirectResponse
    {
        $user = User::create($request->userData());
        $user->syncRoles([$request->role()->value]);

        return redirect()->route('users.index')->with('status', __('Saved.'));
    }

    public function edit(User $user): View
    {
        $this->authorize('update', $user);

        return view('users.form', $this->formData($user));
    }

    public function update(UserRequest $request, User $user, UserSessions $sessions): RedirectResponse
    {
        $data = $request->userData();
        $role = $request->role()->value;
        if ($user->is($request->user())) {
            // Never let an administrator lock themselves out.
            $data['is_active'] = true;
            $role = Role::SuperAdmin->value;
        }
        $user->update($data);
        $user->syncRoles([$role]);

        // A password reset or deactivation signs the user out everywhere else.
        if (isset($data['password']) || ! $user->is_active) {
            $sessions->endAll($user, $user->is($request->user()) ? $request->session()->getId() : null);
        }

        return redirect()->route('users.index')->with('status', __('Saved.'));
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
