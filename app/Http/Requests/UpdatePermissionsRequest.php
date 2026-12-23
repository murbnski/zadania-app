<?php

namespace App\Http\Requests;

use App\Enums\Action;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdatePermissionsRequest extends FormRequest
{
    /**
     * "users" lists the edited rows, because unchecked checkboxes are not sent.
     *
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'users' => ['required', 'array', 'max:100'],
            'users.*' => ['integer'],
            'granted' => ['array'],
            'granted.*' => ['array'],
            'granted.*.*' => [Rule::enum(Action::class)],
        ];
    }

    /**
     * Without the view action the user gets no access to the module.
     *
     * @return array<int, string>
     */
    public function actionsFor(int $userId): array
    {
        $actions = $this->validated("granted.{$userId}", []);

        return in_array(Action::View->value, $actions, true) ? $actions : [];
    }
}
