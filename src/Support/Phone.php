<?php

declare(strict_types=1);

namespace Medox\Sendit\Support;

class Phone
{
    /** +212 6…, 00212 6…, 2126… → 06…; anything else is only stripped of spaces and signs. */
    public static function local(string $phone): string
    {
        $digits = preg_replace('/\D+/', '', $phone) ?? '';

        return preg_replace('/^(?:00)?2120?(\d{9})$/', '0$1', $digits) ?? $digits;
    }
}
