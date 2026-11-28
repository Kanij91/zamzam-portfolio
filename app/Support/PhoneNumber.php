<?php

declare(strict_types=1);

namespace App\Support;

final class PhoneNumber
{
    /**
     * Convert a local Kenyan or international phone number to E.164 format.
     */
    public static function toE164(string $phone): string
    {
        $normalized = preg_replace('/[^\d+]/', '', trim($phone)) ?? '';

        if (str_starts_with($normalized, '+')) {
            return $normalized;
        }

        if (str_starts_with($normalized, '0') && strlen($normalized) > 1) {
            return '+254'.substr($normalized, 1);
        }

        return $normalized;
    }
}
