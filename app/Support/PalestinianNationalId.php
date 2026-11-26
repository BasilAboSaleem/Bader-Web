<?php

namespace App\Support;

/**
 * Palestinian national ID check used by the Ministry of Interior.
 * Nine digits, weights 1 and 2 from the right, and a sum that divides by 10.
 */
final class PalestinianNationalId
{
    public const LENGTH = 9;

    /**
     * Latin digits only, after Arabic and Persian digits are converted.
     */
    public static function digits(string $value): string
    {
        $value = str_replace(
            ['٠', '١', '٢', '٣', '٤', '٥', '٦', '٧', '٨', '٩', '۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹'],
            ['0', '1', '2', '3', '4', '5', '6', '7', '8', '9', '0', '1', '2', '3', '4', '5', '6', '7', '8', '9'],
            trim($value),
        );

        return preg_replace('/\D/u', '', $value) ?? '';
    }

    /**
     * Nine-digit form with leading zeros, or null when the value cannot be an ID.
     */
    public static function normalize(string $value): ?string
    {
        $digits = self::digits($value);

        if ($digits === '' || strlen($digits) > self::LENGTH) {
            return null;
        }

        return str_pad($digits, self::LENGTH, '0', STR_PAD_LEFT);
    }

    public static function passesChecksum(string $normalized): bool
    {
        if (! preg_match('/^\d{9}$/', $normalized)) {
            return false;
        }

        $sum = 0;

        for ($position = 0; $position < self::LENGTH; $position++) {
            $digit = (int) $normalized[self::LENGTH - 1 - $position];
            $product = $digit * ($position % 2 === 0 ? 1 : 2);
            $sum += $product < 10 ? $product : intdiv($product, 10) + ($product % 10);
        }

        return $sum % 10 === 0;
    }

    public static function isValid(string $value): bool
    {
        $normalized = self::normalize($value);

        return $normalized !== null && self::passesChecksum($normalized);
    }

    /**
     * The nine-digit ID to store, or the previously saved value when it is left unchanged.
     *
     * @param  list<string|null>  $kept
     */
    public static function canonical(string $value, array $kept = []): ?string
    {
        $normalized = self::normalize($value);

        if ($normalized !== null && self::passesChecksum($normalized)) {
            return $normalized;
        }

        $digits = self::digits($value);

        foreach ($kept as $candidate) {
            if ($candidate === null || $candidate === '') {
                continue;
            }

            if (self::digits($candidate) === $digits && $digits !== '') {
                return $candidate;
            }
        }

        return null;
    }

    /**
     * Forms of an ID that should match a stored value: the typed digits and the nine-digit form.
     *
     * @return list<string>
     */
    public static function lookupKeys(string $value): array
    {
        $digits = self::digits($value);

        if ($digits === '') {
            return [];
        }

        $keys = [$digits];
        $normalized = self::normalize($value);

        if ($normalized !== null) {
            $keys[] = $normalized;
        }

        return array_values(array_unique($keys));
    }
}
