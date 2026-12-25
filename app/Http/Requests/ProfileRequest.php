<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class ProfileRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        if (is_string($this->input('email'))) {
            $this->merge(['email' => strtolower($this->input('email'))]);
        }
    }

    /** @return array<string,mixed> */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users')->ignore($this->user())],
            'current_password' => [Rule::requiredIf(fn () => $this->input('email') !== $this->user()->email), 'nullable', 'string', Rule::when(fn () => $this->input('email') !== $this->user()->email, 'current_password')],
            'locale' => ['required', Rule::in(['en', 'ms'])],
            'timezone' => ['required', 'string', 'timezone:all'],
            'workspace_name' => ['required', 'string', 'max:100'],
            'workspace_id' => ['missing'], 'user_id' => ['missing'], 'owner_id' => ['missing'], 'role' => ['missing'],
        ];
    }
}
