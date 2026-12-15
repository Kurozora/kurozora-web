<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Facades\Hash;

class ValidateCurrentPassword implements ValidationRule
{
    /**
     * Run the validation rule.
     *
     * @param string  $attribute
     * @param mixed   $value
     * @param Closure $fail
     *
     * @return void
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $password = auth()->user()?->password;

        if (!is_string($value) || $password === null || !Hash::check($value, $password)) {
            $fail(__('This password does not match our records.'));
        }
    }
}
