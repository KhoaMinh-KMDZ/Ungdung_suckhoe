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
            'email' => ['bail', 'required', 'string', 'email', 'max:150', 'unique:users,email'],
            'password' => ['bail', 'required', 'string', 'min:6', new BcryptPassword, 'confirmed'],
        ];
    }

    public function messages(): array
    {
        // Preserve the original framework wording for these existing forms.
        return [
            'email.unique' => __('khoa_auth.register.duplicate_email', [], 'vi'),
            'required' => trans('validation.required', [], 'en'),
            'string' => trans('validation.string', [], 'en'),
            'email' => trans('validation.email', [], 'en'),
            'min' => trans('validation.min.string', [], 'en'),
            'max' => trans('validation.max.string', [], 'en'),
            'confirmed' => trans('validation.confirmed', [], 'en'),
        ];
    }

    public function attributes(): array
    {
        return [
            'name' => __('khoa_auth.original_attributes.name', [], 'vi'),
            'email' => __('khoa_auth.original_attributes.email', [], 'vi'),
            'password' => __('khoa_auth.original_attributes.password', [], 'vi'),
        ];
    }
}
