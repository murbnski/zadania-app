<?php

namespace App\Http\Requests;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class SaveUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->target()->exists
            ? $this->user()->can('update', $this->target())
            : $this->user()->can('users:add');
    }

    /**
     * The edited user, or an empty one when adding.
     */
    private function target(): User
    {
        return $this->route('user') ?? new User;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('email'))) {
            $this->merge(['email' => Str::lower($this->input('email'))]);
        }
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        $user = $this->target();

        $rules = [
            'first_name' => ['required', 'string', 'max:100'],
            'last_name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'string', 'email:filter', 'max:255', Rule::unique('users')->ignore($user)],
            'phone' => ['nullable', 'string', 'max:30', 'regex:/^[0-9+\-\s()]+$/'],
            'position' => ['nullable', 'string', 'max:255'],
        ];

        // Fields without a rule are dropped, so sending them without access has no effect.
        if ($this->user()->can('setPassword', $user)) {
            $rules['password'] = [$user->exists ? 'nullable' : 'required', 'string', 'confirmed', Password::defaults()];
        }

        if ($this->user()->can('changeRole', $user)) {
            $rules['role'] = ['required', Rule::enum(Role::class)];
        }

        if ($this->user()->can('changeStatus', $user)) {
            $rules['is_active'] = ['required', 'boolean'];
        }

        return $rules;
    }

    /**
     * @return array<string, mixed>
     */
    public function userData(): array
    {
        $data = $this->validated();

        if (blank($data['password'] ?? null)) {
            unset($data['password']);
        }

        return $data;
    }
}
