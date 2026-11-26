<?php

namespace App\Support;

class MobileMask
{
    /**
     * Mask the middle of a phone number: 0712345567 -> 071****567.
     * Keeps the first 3 and last 3 digits.
     */
    public static function mask(?string $mobile): string
    {
        $digits = preg_replace('/\D/', '', (string) $mobile);
        $len = strlen($digits);

        if ($len <= 6) {
            return str_repeat('*', $len);
        }

        return substr($digits, 0, 3).str_repeat('*', $len - 6).substr($digits, -3);
    }
}
