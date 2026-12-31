<?php

namespace App\Support;

class PhoneNormalizer
{
    public static function normalize(?string $phone): ?string
    {
        if ($phone === null) {
            return null;
        }

        $raw = trim($phone);
        $digits = preg_replace('/\D+/', '', $raw) ?? '';

        if ($digits === '') {
            return null;
        }

        if (str_starts_with($digits, '00')) {
            $digits = substr($digits, 2);
        }

        if (str_starts_with($raw, '+')) {
            return $digits;
        }

        if (str_starts_with($digits, '91') && strlen($digits) === 12) {
            return $digits;
        }

        if (str_starts_with($digits, '1') && strlen($digits) === 11) {
            return $digits;
        }

        if (str_starts_with($digits, '0') && strlen($digits) === 11) {
            $digits = substr($digits, 1);
        }

        if (strlen($digits) !== 10) {
            return $digits;
        }

        if (self::looksLikeUnitedStates($raw)) {
            return '1'.$digits;
        }

        return '91'.$digits;
    }

    private static function looksLikeUnitedStates(string $raw): bool
    {
        return (bool) preg_match('/^\(?\d{3}\)?[-.\s]\d{3}[-.\s]\d{4}$/', $raw);
    }
}
