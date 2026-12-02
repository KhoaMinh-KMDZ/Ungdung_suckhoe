<?php

namespace App\Http\Requests\Auth;

use App\Rules\BcryptPassword;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;

class LoginRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $email = $this->input('email');

        if (is_string($email)) {
            $this->merge(['email' => Str::lower(trim($email))]);
        }
    }

    public function rules(): array
    {
        return [
            'email' => ['bail', 'required', 'string', 'email', 'max:150', 'ends_with:@gmail.com'],
            'password' => ['bail', 'required', 'string', new BcryptPassword],
            'remember' => ['sometimes', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return ['email.ends_with' => __('khoa_auth.email.gmail_required', [], 'vi')];
    }
}
