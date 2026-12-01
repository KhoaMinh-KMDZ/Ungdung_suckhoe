<?php

namespace App\Http\Requests\Auth;

use App\Rules\BcryptPassword;
use Illuminate\Foundation\Http\FormRequest;

class ChangePasswordRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'current_password' => ['bail', 'required', 'string', new BcryptPassword, 'current_password'],
            'password' => ['bail', 'required', 'string', 'min:6', new BcryptPassword, 'different:current_password', 'confirmed'],
        ];
    }

    public function messages(): array
    {
        // Preserve the original framework wording for these existing forms.
        return [
            'required' => trans('validation.required', [], 'en'),
            'string' => trans('validation.string', [], 'en'),
            'min' => trans('validation.min.string', [], 'en'),
            'current_password' => trans('validation.current_password', [], 'en'),
            'different' => trans('validation.different', [], 'en'),
            'confirmed' => trans('validation.confirmed', [], 'en'),
        ];
    }

    public function attributes(): array
    {
        return [
            'current_password' => __('khoa_auth.original_attributes.current_password', [], 'vi'),
            'password' => __('khoa_auth.original_attributes.password', [], 'vi'),
        ];
    }
}
