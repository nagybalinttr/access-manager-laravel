<?php

namespace App\Modules\Identity\Fortify;

use Closure;
use Illuminate\Contracts\Validation\Rule;
use Illuminate\Validation\Rules\Password;

trait PasswordValidationRules
{
    /**
     * Get the validation rules used to validate passwords.
     *
     * The minimum length comes from Password::defaults() in
     * IdentityServiceProvider.
     *
     * @return array<int, Rule|Closure|array<mixed>|string>
     */
    protected function passwordRules(): array
    {
        return ['required', 'string', Password::default(), $this->fitsBcrypt(...), 'confirmed'];
    }

    /**
     * Bcrypt uses only the first 72 bytes of a password and silently ignores
     * the rest. Letters with accents take 2 bytes and emoji 4, so the limit
     * is checked in bytes, not characters ('max:72' counts characters).
     */
    private function fitsBcrypt(string $attribute, mixed $value, Closure $fail): void
    {
        if (is_string($value) && strlen($value) > 72) {
            $fail('The :attribute field must not be longer than 72 bytes (letters with accents and emoji count as more than one).');
        }
    }
}
