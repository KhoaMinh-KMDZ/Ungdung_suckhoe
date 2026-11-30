<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class BcryptPassword implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (strlen($value) > 72) {
            $fail('Mật khẩu được dùng tối đa 72 byte.');
        } elseif (str_contains($value, "\0")) {
            $fail('Mật khẩu chứa ký tự không hợp lệ.');
        }
    }
}
