<?php

namespace Spatie\LaravelData\Support\Validation;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class EnsureSupportedCollectionKey implements ValidationRule
{
    public bool $implicit = true;

    public static function supports(int|string $key): bool
    {
        $key = (string) $key;

        if (str_contains($key, '*')) {
            return false;
        }

        return ! str_ends_with($key, '\\');
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! self::supports($attribute)) {
            $fail('The :attribute key must not contain an asterisk or end with a backslash.');
        }
    }
}
