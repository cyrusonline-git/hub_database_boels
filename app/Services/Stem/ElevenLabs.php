<?php

namespace App\Services\Stem;

use App\Models\CoreInstelling;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;

/**
 * Stemassistent Nova (Wim 06-12-2026): tekst → spraak via ElevenLabs. De sleutel staat versleuteld in core_instellingen
 * en gaat nooit naar de browser. Elke uitgesproken zin wordt als mp3 bewaard (storage/app/stem), zodat vaste zinnen
 * maar één keer credits kosten.
 */
class ElevenLabs
{
    public const MODEL = 'eleven_flash_v2_5';   // snel, meertalig (ook Nederlands), half zoveel credits

    public function ingesteld(): bool
    {
        return (bool) (CoreInstelling::geheim('elevenlabs_sleutel') && CoreInstelling::waarde('elevenlabs_stem'));
    }

    /** Pad (relatief in de local disk) naar een mp3 met deze tekst. Gooit een RuntimeException met een leesbare melding. */
    public function spreek(string $tekst): string
    {
        $tekst = trim(preg_replace('/\s+/', ' ', $tekst));
        $sleutel = CoreInstelling::geheim('elevenlabs_sleutel');
        $stem = CoreInstelling::waarde('elevenlabs_stem');
        if (! $sleutel || ! $stem) {
            throw new \RuntimeException('De stemassistent is nog niet ingesteld (sleutel of stem ontbreekt).');
        }
        $pad = 'stem/'.md5($stem.'|'.self::MODEL.'|'.$tekst).'.mp3';
        if (Storage::disk('local')->exists($pad)) {
            return $pad;
        }
        $r = Http::timeout(30)->withHeaders(['xi-api-key' => $sleutel, 'Accept' => 'audio/mpeg'])
            ->post('https://api.elevenlabs.io/v1/text-to-speech/'.rawurlencode($stem).'?output_format=mp3_44100_128', [
                'text' => $tekst,
                'model_id' => self::MODEL,
                'voice_settings' => ['stability' => 0.6, 'similarity_boost' => 0.8, 'style' => 0.15, 'use_speaker_boost' => true],
            ]);
        if (! $r->successful()) {
            $detail = $r->json('detail.message') ?? $r->json('detail.status') ?? $r->status();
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
