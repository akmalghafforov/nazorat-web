<?php

namespace App\Http\Requests;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/** Create or edit a user account (super administrators only). */
class UserRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->route('user');

        return $user instanceof User
            ? $this->user()->can('update', $user)
            : $this->user()->can('create', User::class);
    }

    public function rules(): array
    {
        $user = $this->route('user');

        return [
            'name' => ['required', 'string', 'max:255'],
            'position' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:64'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users')->ignore($user)],
            'role' => ['required', Rule::enum(Role::class)],
            'institution_id' => [
                Rule::requiredIf(fn () => $this->role()?->isInstitutionRole()),
                'nullable', 'integer',
                Rule::exists('institutions', 'id')->whereNull('deleted_at')->where('is_active', true),
            ],
            'password' => [$user ? 'nullable' : 'required', 'confirmed', Password::min(12)->letters()->numbers()],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }

    public function role(): ?Role
    {
        return Role::tryFrom((string) $this->input('role'));
    }

    /**
     * Attributes for the user model; the password only when one was typed.
     *
     * @return array<string, mixed>
     */
    public function userData(): array
    {
        $data = collect($this->validated())->except(['role', 'password'])->all();
        if (! $this->role()->isInstitutionRole()) {
            $data['institution_id'] = null;
        }
        $data['is_active'] = $this->boolean('is_active');
        if ($this->filled('password')) {
            $data['password'] = $this->validated('password');
        }

        return $data;
    }
}
