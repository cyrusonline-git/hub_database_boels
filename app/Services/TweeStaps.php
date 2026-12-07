<?php

namespace App\Services;

use App\Models\User;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Tweestapsverificatie met tijdgebonden codes (TOTP, RFC 6238: SHA1, 6 cijfers, 30 seconden) — werkt met de
 * Wachtwoorden-app op iPhone/Mac, Google Authenticator, 1Password enz. (Wim 07-12-2026).
 * Het geheim staat versleuteld in users.two_factor_secret; een code kan maar één keer gebruikt worden.
 */
class TweeStaps
{
    public const UITGEVER = 'Boels CORE';

    private const BASE32 = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';

    public static function nieuwGeheim(): string
    {
        $bytes = random_bytes(20);
        $bits = '';
        foreach (str_split($bytes) as $b) {
            $bits .= str_pad(decbin(ord($b)), 8, '0', STR_PAD_LEFT);
        }
        $uit = '';
        foreach (str_split($bits, 5) as $groep) {
            $uit .= self::BASE32[bindec(str_pad($groep, 5, '0'))];
        }

        return $uit;   // 32 tekens
    }

    private static function base32Decode(string $s): string
    {
        $s = strtoupper(preg_replace('/[^A-Za-z2-7]/', '', $s));
        $bits = '';
        foreach (str_split($s) as $c) {
            $bits .= str_pad(decbin(strpos(self::BASE32, $c)), 5, '0', STR_PAD_LEFT);
        }
        $uit = '';
        foreach (str_split($bits, 8) as $byte) {
            if (strlen($byte) === 8) {
                $uit .= chr(bindec($byte));
            }
        }

        return $uit;
    }

    public static function code(string $geheim, int $stap): string
    {
        $hash = hash_hmac('sha1', pack('J', $stap), self::base32Decode($geheim), true);
        $o = ord($hash[19]) & 0xF;
        $getal = ((ord($hash[$o]) & 0x7F) << 24) | (ord($hash[$o + 1]) << 16) | (ord($hash[$o + 2]) << 8) | ord($hash[$o + 3]);

        return str_pad((string) ($getal % 1000000), 6, '0', STR_PAD_LEFT);
    }

    public static function stap(?int $tijd = null): int
    {
        return intdiv($tijd ?? time(), 30);
    }

    /** Geeft de tijdstap terug als de code klopt (±1 stap speling voor klokverschil), anders null. */
    public static function controleer(string $geheim, string $code, ?int $nietVoor = null): ?int
    {
        $code = preg_replace('/\D/', '', $code);
        if (strlen($code) !== 6) {
            return null;
        }
        $nu = self::stap();
        foreach ([0, -1, 1] as $d) {
            $s = $nu + $d;
            if (($nietVoor === null || $s > $nietVoor) && hash_equals(self::code($geheim, $s), $code)) {
                return $s;
            }
        }

        return null;
    }

    /** Code (of herstelcode) van een gebruiker met tweestaps aan controleren; markeert hem als gebruikt. */
    public static function controleerGebruiker(User $u, string $invoer): bool
    {
        if (! $u->two_factor_secret) {
            return false;
        }
        $stap = self::controleer($u->two_factor_secret, $invoer, $u->two_factor_last_step);
        if ($stap !== null) {
            $u->forceFill(['two_factor_last_step' => $stap])->save();

            return true;
        }
        // Herstelcode (eenmalig): xxxxx-xxxxx
        $schoon = strtolower(trim($invoer));
        $codes = (array) ($u->two_factor_recovery_codes ?? []);
        foreach ($codes as $i => $hash) {
            if (preg_match('/^[a-z0-9]{5}-[a-z0-9]{5}$/', $schoon) && Hash::check($schoon, $hash)) {
                unset($codes[$i]);
                $u->forceFill(['two_factor_recovery_codes' => array_values($codes)])->save();

                return true;
            }
        }

        return false;
    }

    /** @return array{0: array<int,string>, 1: array<int,string>} [leesbare codes, hashes] */
    public static function herstelcodes(int $aantal = 8): array
    {
        $leesbaar = [];
        for ($i = 0; $i < $aantal; $i++) {
            $leesbaar[] = strtolower(Str::random(5).'-'.Str::random(5));
        }

        return [$leesbaar, array_map(fn ($c) => Hash::make($c), $leesbaar)];
    }

    public static function otpauth(User $u, string $geheim): string
    {
        $label = rawurlencode(self::UITGEVER.':'.$u->email);

        return "otpauth://totp/{$label}?secret={$geheim}&issuer=".rawurlencode(self::UITGEVER).'&algorithm=SHA1&digits=6&period=30';
    }

    public static function qrSvg(string $tekst): string
    {
        $writer = new Writer(new ImageRenderer(new RendererStyle(220, 1), new SvgImageBackEnd));

        return $writer->writeString($tekst);
    }
}
