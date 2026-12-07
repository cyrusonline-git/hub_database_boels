<?php

namespace App\Services\Stem;

use App\Models\CoreInstelling;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;

/**
 * Stemassistent Nova (Wim 06-12-2026): tekst → spraak via ElevenLabs. De sleutel staat versleuteld in core_instellingen
 * en gaat nooit naar de browser. Elke uitgesproken zin wordt als mp3 bewaard (storage/app/stem), zodat vaste zinnen
 * maar één keer credits kosten.
 */
class ElevenLabs
{
    // Model uit de instelling: standaard 'eleven_flash_v2_5' (snel, half zoveel credits — Wim 07-12-2026, tegoed was op)
    public static function model(): string
    {
        return CoreInstelling::waarde('elevenlabs_model', 'eleven_flash_v2_5');
    }

    /** Zelfde tekstopschoning en cachepad als spreek(); null als de stem nog niet is ingesteld. */
    public static function pad(string $tekst, array $over = []): ?string
    {
        $stem = CoreInstelling::waarde('elevenlabs_stem');
        if (! $stem) {
            return null;
        }
        $tekst = trim(preg_replace('/\s+/', ' ', $tekst));

        return 'stem/'.md5($stem.'|'.json_encode(self::afstelling($over)).'|v3|'.$tekst).'.mp3';
    }

    /** Staat deze zin al als mp3 klaar (kost dan geen credits)? */
    public static function bewaard(string $tekst): bool
    {
        $pad = self::pad($tekst);

        return $pad && Storage::disk('local')->exists($pad);
    }

    public function ingesteld(): bool
    {
        return (bool) (CoreInstelling::geheim('elevenlabs_sleutel') && CoreInstelling::waarde('elevenlabs_stem'));
    }

    /** Pad (relatief in de local disk) naar een mp3 met deze tekst. Gooit een RuntimeException met een leesbare melding. */
    public const MODELLEN = ['eleven_v4' => 'Eleven v4 (nieuwste, zoals in ElevenLabs)', 'eleven_v3' => 'Eleven v3 (expressief)', 'eleven_multilingual_v2' => 'Multilingual v2 (stabiel)', 'eleven_flash_v2_5' => 'Flash v2.5 (snel, ½ credit)'];

    /** Standaard stemafstelling uit de instellingen, eventueel overschreven (beheerder test in het afstemscherm). */
    public static function afstelling(array $over = []): array
    {
        $g = fn ($k, $std) => (float) (CoreInstelling::waarde($k) ?? $std);
        $a = ['model' => self::model(), 'stability' => $g('nova_stability', 0.78), 'similarity' => $g('nova_similarity', 0.9), 'style' => $g('nova_style', 0.0), 'speed' => $g('nova_speed', 1.0)];
        foreach (['stability', 'similarity', 'style'] as $k) {
            if (isset($over[$k]) && is_numeric($over[$k])) {
                $a[$k] = max(0, min(1, (float) $over[$k]));
            }
        }
        if (isset($over['speed']) && is_numeric($over['speed'])) {
            $a['speed'] = max(0.7, min(1.2, (float) $over['speed']));
        }
        if (! empty($over['model']) && isset(self::MODELLEN[$over['model']])) {
            $a['model'] = $over['model'];
        }

        return $a;
    }

    public function spreek(string $tekst, array $over = []): string
    {
        $af = self::afstelling($over);
        $tekst = trim(preg_replace('/\s+/', ' ', $tekst));
        $sleutel = CoreInstelling::geheim('elevenlabs_sleutel');
        $stem = CoreInstelling::waarde('elevenlabs_stem');
        if (! $sleutel || ! $stem) {
            throw new \RuntimeException('De stemassistent is nog niet ingesteld (sleutel of stem ontbreekt).');
        }
        $pad = self::pad($tekst, $over);
        if (Storage::disk('local')->exists($pad)) {
            return $pad;
        }
        // Tegoed op? Dan een uur lang niet steeds opnieuw bij ElevenLabs aankloppen (Nova valt terug op de Chrome-stem)
        if (Cache::has('elevenlabs_op')) {
            throw new \RuntimeException('Het tegoed bij ElevenLabs is op voor deze maand.');
        }
        $r = Http::timeout(30)->withHeaders(['xi-api-key' => $sleutel, 'Accept' => 'audio/mpeg'])
            ->post('https://api.elevenlabs.io/v1/text-to-speech/'.rawurlencode($stem).'?output_format=mp3_44100_128', [
                'text' => $tekst,
                'model_id' => $af['model'],
                'voice_settings' => ['stability' => $af['stability'], 'similarity_boost' => $af['similarity'], 'style' => $af['style'], 'speed' => $af['speed'], 'use_speaker_boost' => true],
            ]);
        if (! $r->successful()) {
            $detail = $r->json('detail.message') ?? $r->json('detail.status') ?? $r->status();
            // ElevenLabs geeft bij een leeg tegoed óók 401 (status quota_exceeded): eerst daarop controleren
            if (str_contains(strtolower($r->json('detail.status').' '.$detail), 'quota')) {
                Cache::put('elevenlabs_op', true, now()->addHour());
                throw new \RuntimeException('Het tegoed bij ElevenLabs is op voor deze maand.');
            }
            throw new \RuntimeException(match ($r->status()) {
                401 => 'ElevenLabs weigert de sleutel (controleer de API-sleutel).',
                404 => 'ElevenLabs kent deze stem niet (controleer het Voice-ID).',
                429 => 'Even te veel tegelijk bij ElevenLabs; probeer het zo opnieuw.',
                default => str_contains(strtolower((string) $detail), 'quota') ? 'Het tegoed bij ElevenLabs is op voor deze maand.' : 'ElevenLabs gaf een fout: '.$detail,
            });
        }
        Storage::disk('local')->put($pad, $r->body());

        return $pad;
    }

    /** Resterend tegoed (voor het beheerscherm); null als het niet lukt. */
    public function tegoed(): ?array
    {
        $sleutel = CoreInstelling::geheim('elevenlabs_sleutel');
        if (! $sleutel) {
            return null;
        }
        try {
            $r = Http::timeout(10)->withHeaders(['xi-api-key' => $sleutel])->get('https://api.elevenlabs.io/v1/user/subscription');

            return $r->successful() ? ['gebruikt' => (int) $r->json('character_count'), 'limiet' => (int) $r->json('character_limit'), 'abonnement' => $r->json('tier')] : null;
        } catch (\Throwable $e) {
            return null;
        }
    }
}
