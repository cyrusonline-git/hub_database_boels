<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;

/** Sleutel/waarde-instellingen van CORE. Geheimen (API-sleutels) versleuteld met de app-sleutel. */
class CoreInstelling extends Model
{
    protected $table = 'core_instellingen';
    protected $guarded = [];

    public static function waarde(string $sleutel, ?string $standaard = null): ?string
    {
        $alles = Cache::remember('core_instellingen', 300, fn () => static::query()->pluck('waarde', 'sleutel')->all());

        return isset($alles[$sleutel]) && $alles[$sleutel] !== '' ? $alles[$sleutel] : $standaard;
    }

    public static function zet(string $sleutel, ?string $waarde): void
    {
        static::updateOrCreate(['sleutel' => $sleutel], ['waarde' => $waarde]);
        Cache::forget('core_instellingen');
    }

    public static function geheim(string $sleutel): ?string
    {
        $v = static::waarde($sleutel);
        if (! $v) {
            return null;
        }
        try {
            return Crypt::decryptString($v);
        } catch (\Throwable $e) {
            return null;
        }
    }

    public static function zetGeheim(string $sleutel, ?string $waarde): void
    {
        static::zet($sleutel, $waarde ? Crypt::encryptString($waarde) : null);
    }
}
