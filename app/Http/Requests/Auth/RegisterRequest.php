<?php

namespace App\Http\Requests\Auth;

use App\Rules\BcryptPassword;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;

class RegisterRequest extends FormRequest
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
            'name' => ['bail', 'required', 'string', 'max:100'],
            'email' => ['bail', 'required', 'string', 'email', 'max:150', 'ends_with:@gmail.com', 'unique:users,email'],
            'password' => ['bail', 'required', 'string', 'min:6', new BcryptPassword, 'confirmed'],
        ];
    }

    public function messages(): array
    {
        return [
            'email.ends_with' => __('khoa_auth.email.gmail_required', [], 'vi'),
            'email.unique' => __('khoa_auth.register.duplicate_email', [], 'vi'),
        ];
    }
}
