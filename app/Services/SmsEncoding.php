<?php

namespace App\Services;

class SmsEncoding
{
    private const GSM7_BASIC = "@£\$¥èéùìòÇ\nØø\rÅåΔ_ΦΓΛΩΠΨΣΘΞ !\"#¤%&'()*+,-./0123456789:;<=>?¡ABCDEFGHIJKLMNOPQRSTUVWXYZÄÖÑÜ§¿abcdefghijklmnopqrstuvwxyzäöñüà";
    private const GSM7_EXTENDED = "^{}\\[~]|€";

    /**
     * Normalizuje broj u E.164 format.
     * Ako je podešen TELTONIKA_DEFAULT_COUNTRY_CODE (npr. +381), lokalne brojeve koji počinju sa 0
     * pretvara u međunarodni format.
     */
    public static function normalizePhone(string $raw, ?string $defaultCountryCode = null): string
    {
        $clean = preg_replace('/[\s\-\(\)\.]/', '', trim($raw)) ?? '';

        if (str_starts_with($clean, '00')) {
            return '+'.substr($clean, 2);
        }

        $cc = trim((string) ($defaultCountryCode ?? config('teltonika.default_country_code', '')));
        if ($cc !== '' && preg_match('/^0\d{6,11}$/', $clean)) {
            $ccNormalized = str_starts_with($cc, '+') ? $cc : '+'.ltrim($cc, '+0');

            return $ccNormalized.substr($clean, 1);
        }

        return $clean;
    }

    public static function isValidE164(string $phone): bool
    {
        return (bool) preg_match('/^\+[1-9]\d{6,14}$/', $phone);
    }

    /**
     * Vraća ['encoding' => 'gsm7'|'ucs2', 'length' => int, 'segments' => int, 'per_segment' => int].
     */
    public static function analyze(string $text): array
    {
        $isGsm7 = true;
        $gsmLength = 0;

        $chars = preg_split('//u', $text, -1, PREG_SPLIT_NO_EMPTY) ?: [];

        foreach ($chars as $char) {
            if (str_contains(self::GSM7_BASIC, $char)) {
                $gsmLength += 1;
            } elseif (str_contains(self::GSM7_EXTENDED, $char)) {
                $gsmLength += 2;
            } else {
                $isGsm7 = false;
                break;
            }
        }

        if ($isGsm7) {
            $perSingle = 160;
            $perMulti = 153;
            $segments = $gsmLength <= $perSingle ? 1 : (int) ceil($gsmLength / $perMulti);

            return [
                'encoding' => 'gsm7',
                'length' => $gsmLength,
                'segments' => max(1, $segments),
                'per_segment' => $segments === 1 ? $perSingle : $perMulti,
            ];
        }

        $len = mb_strlen($text, 'UTF-8');
        $perSingle = 70;
        $perMulti = 67;
        $segments = $len <= $perSingle ? 1 : (int) ceil($len / $perMulti);

        return [
            'encoding' => 'ucs2',
            'length' => $len,
            'segments' => max(1, $segments),
            'per_segment' => $segments === 1 ? $perSingle : $perMulti,
        ];
    }
}
