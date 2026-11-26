<?php

namespace App\Rules;

use App\Support\Phone;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * DR-02: accepts 07XX…, 01XX…, 2547XX… or +2547XX… and rejects anything else.
 */
class KenyanPhone implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || ! Phone::isValid($value)) {
            $fail('The :attribute must be a valid Kenyan phone number, e.g. 0712 345 678 or +254 712 345 678.');
        }
    }
}
