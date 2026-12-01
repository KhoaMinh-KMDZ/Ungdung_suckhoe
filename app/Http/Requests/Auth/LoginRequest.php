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
            'email' => ['bail', 'required', 'string', 'email', 'max:150'],
            'password' => ['bail', 'required', 'string', new BcryptPassword],
            'remember' => ['sometimes', 'boolean'],
        ];
    }

    public function messages(): array
    {
        // Preserve the original framework wording for these existing forms.
        return [
            'required' => trans('validation.required', [], 'en'),
            'string' => trans('validation.string', [], 'en'),
            'email' => trans('validation.email', [], 'en'),
            'max' => trans('validation.max.string', [], 'en'),
            'boolean' => trans('validation.boolean', [], 'en'),
        ];
    }

    public function attributes(): array
    {
        return [
            'email' => __('khoa_auth.original_attributes.email', [], 'vi'),
            'password' => __('khoa_auth.original_attributes.password', [], 'vi'),
        ];
    }
}
