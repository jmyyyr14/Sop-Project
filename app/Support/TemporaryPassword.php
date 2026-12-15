<?php

namespace App\Support;

class TemporaryPassword
{
    private const UPPERCASE = 'ABCDEFGHJKLMNPQRSTUVWXYZ';

    private const LOWERCASE = 'abcdefghjkmnpqrstuvwxyz';

    private const DIGITS = '23456789';

    private const SYMBOLS = '@#%+-=';

    /**
     * Generate a strong temporary password free of ambiguous glyphs (0/O, 1/l/I)
     * and free of characters that break HTML attributes or WhatsApp/chat formatting.
     */
    public static function generate(int $length = 14): string
    {
        $length = max(12, $length);

        $sets = [
            self::UPPERCASE,
            self::LOWERCASE,
            self::DIGITS,
            self::SYMBOLS,
        ];

        $all = implode('', $sets);
        $chars = [];

        foreach ($sets as $set) {
            $chars[] = $set[random_int(0, strlen($set) - 1)];
        }

        for ($i = count($chars); $i < $length; $i++) {
            $chars[] = $all[random_int(0, strlen($all) - 1)];
        }

        // Fisher-Yates shuffle using CSPRNG
        for ($i = count($chars) - 1; $i > 0; $i--) {
            $j = random_int(0, $i);
            [$chars[$i], $chars[$j]] = [$chars[$j], $chars[$i]];
        }

        return implode('', $chars);
    }
}
