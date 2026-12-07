<?php

namespace App\Support;

/**
 * Gedeelde sleutel voor de interne koppelingen (/api/internal/*) tussen CORE en de apps op hetzelfde hostingaccount
 * (Wim 07-12-2026). De sleutel staat in een bestand BUITEN alle websites: <domains>/.core-intern-sleutel. Elke app op
 * dit account kan het lezen en stuurt de waarde mee als header X-Core-Intern; andere klanten op dezelfde server
 * (gedeeld IP-adres) kunnen dat niet. Zo hoeft er niets met de hand in .env-bestanden.
 */
class InternSleutel
{
    public const HEADER = 'X-Core-Intern';

    public static function pad(): string
    {
        return \App\Vraagbaak\DataBrug::domainsDir().'/.core-intern-sleutel';
    }

    /** De sleutel; maakt hem eenmalig aan als hij er nog niet is. Leeg als het bestand niet te maken is. */
    public static function waarde(): string
    {
        $pad = self::pad();
        if (! is_file($pad)) {
            $dir = dirname($pad);
            if (! is_dir($dir) || ! is_writable($dir)) {
                return '';
            }
            @file_put_contents($pad, bin2hex(random_bytes(32)), LOCK_EX);
            @chmod($pad, 0600);
        }
        $k = trim((string) @file_get_contents($pad));

        return strlen($k) >= 32 ? $k : '';
    }

    public static function klopt(?string $gegeven): bool
    {
        $k = self::waarde();

        return $k !== '' && is_string($gegeven) && $gegeven !== '' && hash_equals($k, $gegeven);
    }
}
