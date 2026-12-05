<?php

namespace App\Support;

class PhoneHelper
{
    public const VALIDATION_REGEX = '/^(\+[1-9][0-9]{5,14}|[0-9]{10})$/';

    /**
     * Normalize a phone number paired with an optional country dial code.
     * - Preserves Indian (+91) numbers as 10-digit strings to stay 100% compatible with existing accounts/login/search.
     * - Preserves international numbers with their country code in E.164 format (+[code][number]).
     */
    public static function normalize(?string $phone, ?string $countryCode = null): ?string
    {
        $raw = trim((string) $phone);
        if ($raw === '') {
            return null;
        }

        $ccDigits = $countryCode !== null ? preg_replace('/\D/', '', $countryCode) : '';

        if ($ccDigits !== '') {
            $localDigits = preg_replace('/\D/', '', ltrim($raw, '+'));
            if ($localDigits === '') {
                return null;
            }

            if ($ccDigits === '91') {
                if (strlen($localDigits) === 12 && str_starts_with($localDigits, '91')) {
                    $localDigits = substr($localDigits, 2);
                } elseif (strlen($localDigits) === 11 && str_starts_with($localDigits, '0')) {
                    $localDigits = substr($localDigits, 1);
                }

                return $localDigits;
            }

            // If user already pasted the full country code inside local field, avoid duplicating it
            if (str_starts_with($raw, '+'.$ccDigits)) {
                $localDigits = substr($localDigits, strlen($ccDigits));
            } elseif (str_starts_with($localDigits, '0') && strlen($localDigits) > 7) {
                $localDigits = ltrim($localDigits, '0');
            }

            return '+'.$ccDigits.$localDigits;
        }

        // No explicit country code provided: inspect raw string
        $digits = preg_replace('/\D/', '', $raw);
        if ($digits === '') {
            return null;
        }

        if (str_starts_with($raw, '+')) {
            // Explicit +91 Indian number -> normalize to 10 digits if applicable
            if (str_starts_with($digits, '91') && strlen($digits) === 12) {
                return substr($digits, 2);
            }

            return '+'.$digits;
        }

        // Bare digits without '+'
        if (strlen($digits) === 12 && str_starts_with($digits, '91')) {
            return substr($digits, 2);
        }
        if (strlen($digits) === 11 && str_starts_with($digits, '0')) {
            return substr($digits, 1);
        }

        return $digits;
    }

    /**
     * Check whether a normalized phone string is valid (10 digits OR E.164 +[6-15 digits]).
     */
    public static function isValid(?string $phone): bool
    {
        if (empty($phone)) {
            return false;
        }

        return preg_match(self::VALIDATION_REGEX, trim($phone)) === 1;
    }

    /**
     * Format any phone number into digits-only international format for wa.me links.
     */
    public static function toWhatsappNumber(?string $phone): ?string
    {
        $raw = trim((string) $phone);
        if ($raw === '') {
            return null;
        }

        $digits = preg_replace('/\D/', '', $raw);
        if ($digits === '') {
            return null;
        }

        if (str_starts_with($raw, '+')) {
            return $digits;
        }

        if (strlen($digits) === 10) {
            return '91'.$digits;
        }

        if (strlen($digits) === 11 && str_starts_with($digits, '0')) {
            return '91'.substr($digits, 1);
        }

        return $digits;
    }
}
