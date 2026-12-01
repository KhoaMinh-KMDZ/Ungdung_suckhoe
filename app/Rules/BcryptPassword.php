<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class BcryptPassword implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (strlen($value) > 72) {
            $fail(__('khoa_auth.password.too_many_bytes', [], 'vi'));
        } elseif (str_contains($value, "\0")) {
            $fail(__('khoa_auth.password.invalid_character', [], 'vi'));
        }
    }
}
