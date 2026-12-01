<?php

namespace App\Http\Requests\Admin;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ToggleAccountRequest extends FormRequest
{
    protected $redirectRoute = 'admin.users.index';

    public function rules(): array
    {
        return $this->routeIs('admin.users.toggle-status')
            ? ['expected_active' => ['nullable', Rule::in(['0', '1'])]]
            : ['expected_role' => ['nullable', Rule::in([User::ROLE_USER, User::ROLE_COACH])]];
    }

    public function attributes(): array
    {
        return [
            'expected_active' => __('khoa_admin.accounts.attributes.expected_active', [], 'vi'),
            'expected_role' => __('khoa_admin.accounts.attributes.expected_role', [], 'vi'),
        ];
    }

    public function messages(): array
    {
        return [
            'expected_active.in' => __('khoa_admin.accounts.validation.invalid_status', [], 'vi'),
            'expected_role.in' => __('khoa_admin.accounts.validation.invalid_role', [], 'vi'),
        ];
    }
}
