<?php

namespace App\Support;

/**
 * DR-02: phone numbers are stored in the +254 international format.
 */
class Phone
{
    /**
     * Normalise a Kenyan mobile/landline number to +254XXXXXXXXX.
     * Returns null when the input cannot be a valid Kenyan number.
     */
    public static function normalize(?string $input): ?string
    {
        if ($input === null) {
            return null;
        }

        $digits = preg_replace('/\D+/', '', $input);

        if (str_starts_with($digits, '254')) {
            $local = substr($digits, 3);
        } elseif (str_starts_with($digits, '0')) {
            $local = substr($digits, 1);
        } else {
            $local = $digits;
        }

        // Kenyan numbers have 9 digits after the country code and start with 1 or 7.
        if (! preg_match('/^[17]\d{8}$/', $local)) {
            return null;
        }

        return '+254'.$local;
    }

    public static function isValid(?string $input): bool
    {
        return self::normalize($input) !== null;
    }
}
