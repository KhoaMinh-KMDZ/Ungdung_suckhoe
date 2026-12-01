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
}
