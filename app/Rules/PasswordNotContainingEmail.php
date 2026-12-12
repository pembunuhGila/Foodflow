<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Str;
use Illuminate\Translation\PotentiallyTranslatedString;

class PasswordNotContainingEmail implements ValidationRule
{
    public function __construct(
        private readonly ?string $email
    ) {}

    /**
     * Run the validation rule.
     *
     * @param  Closure(string, ?string=): PotentiallyTranslatedString  $fail
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || $this->email === null || trim($this->email) === '') {
            return;
        }

        $normalizedPassword = Str::lower($value);
        $normalizedEmail = Str::lower(trim($this->email));
        $localPart = Str::before($normalizedEmail, '@');

        if ($normalizedPassword === $normalizedEmail || str_contains($normalizedPassword, $normalizedEmail)) {
            $fail('Kata sandi tidak boleh sama dengan atau mengandung alamat email akun.');

            return;
        }

        if (mb_strlen($localPart) >= 3 && str_contains($normalizedPassword, $localPart)) {
            $fail('Kata sandi tidak boleh mengandung bagian nama dari alamat email akun.');
        }
    }
}
