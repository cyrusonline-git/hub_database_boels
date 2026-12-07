<?php

namespace App\Services\Bulkretour;

use App\Models\Bulkretour\Artikel;
use App\Models\Bulkretour\Melding;
use App\Models\CoreInstelling;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;

/** Een bulkretour melden: opslaan + mail naar de binnendienst (zelfde tekst als de oude app). */
class Melder
{
    public const STANDAARD_NAAR = 'west.industrial@boels.nl';

    /** Naar wie gaat de mail? Testfase (standaard aan tot de omzetting): naar de melder zelf. */
    public static function ontvangers(?string $melderEmail): array
    {
        if (self::testfase()) {
            return $melderEmail ? [$melderEmail] : [];
        }

        return self::binnendienst();
    }

    public static function binnendienst(): array
    {
        $lijst = preg_split('/[;,\s]+/', (string) CoreInstelling::waarde('bulkretour_mail_naar', self::STANDAARD_NAAR)) ?: [];

        return array_values(array_filter($lijst, fn ($a) => filter_var($a, FILTER_VALIDATE_EMAIL)));
    }

    public static function mailUit(): bool
    {
        return CoreInstelling::waarde('bulkretour_mail_uit', '0') === '1';
    }

    public static function testfase(): bool
    {
        return CoreInstelling::waarde('bulkretour_testfase', '1') === '1';
    }

    /**
     * @param  array<int|string, mixed>  $aantallen  artikel-id => aantal
     */
    public function meld(string $naam, ?string $email, array $aantallen, ?string $overigNaam, mixed $overigAantal, ?string $project, ?string $opmerking): Melding
    {
        $regels = [];
        $ids = array_map('intval', array_keys(array_filter($aantallen, fn ($n) => (int) $n > 0)));
        $artikelen = $ids ? Artikel::actief()->whereIn('id', $ids)->get()->keyBy('id') : collect();
        foreach ($aantallen as $id => $n) {
            $n = (int) $n;
            if ($n > 0 && $artikelen->has((int) $id)) {
                $a = $artikelen[(int) $id];
                $regels[] = ['artikel_naam' => $a->naam, 'subgroep' => $a->subgroep, 'aantal' => min($n, 99999), 'is_overig' => false];
            }
        }
        $overigNaam = trim((string) $overigNaam);
        $overigAantal = (int) $overigAantal;
        if ($overigNaam !== '' && $overigAantal <= 0) {
            throw ValidationException::withMessages(['overig_aantal' => 'Vul ook een aantal in bij "Overig".']);
        }
        if ($overigNaam !== '') {
            $regels[] = ['artikel_naam' => mb_substr($overigNaam, 0, 200), 'subgroep' => null, 'aantal' => min($overigAantal, 99999), 'is_overig' => true];
        }
        if (! $regels) {
            throw ValidationException::withMessages(['aantal' => 'Vul bij minimaal één artikel een aantal in (of gebruik "Overig").']);
        }

        $project = trim((string) $project) ?: null;
        $opmerking = trim((string) $opmerking) ?: null;
        $melding = DB::transaction(function () use ($naam, $email, $project, $opmerking, $regels) {
            $m = Melding::create(['melder_naam' => $naam, 'melder_email' => $email, 'project' => $project, 'opmerking' => $opmerking, 'created_at' => now()]);
            $m->regels()->createMany($regels);

            return $m;
        });

        $this->mail($melding->load('regels'));

        return $melding;
    }

    public function mail(Melding $m): bool
    {
        $naar = self::ontvangers($m->melder_email);
        $onderwerp = 'Bulkretour gemeld door '.$m->melder_naam.($m->project ? ' — '.$m->project : '');
        $streep = str_repeat('-', 62);
        $body = "Er is een bulkretour gemeld via de Bulkretour-app.\n\n"
            .'Gemeld door : '.$m->melder_naam.($m->melder_email ? " ({$m->melder_email})" : '')."\n"
            .'Datum/tijd  : '.$m->created_at->timezone('Europe/Amsterdam')->format('d-m-Y H:i')."\n"
            .($m->project ? "Project     : {$m->project}\n" : '')
            ."\nRetour gemeld:\n{$streep}\n";
        foreach ($m->regels as $r) {
            $body .= str_pad($r->aantal.'x', 7).$r->artikel_naam.($r->is_overig ? ' (overig)' : '').($r->subgroep ? " [subgroep {$r->subgroep}]" : '')."\n";
        }
        $body .= $streep."\n".($m->opmerking ? "\nOpmerking:\n{$m->opmerking}\n" : '')."\n— Automatisch bericht van ".route('bulkretour.melden')."\n";
        if (self::testfase()) {
            $body = "TESTFASE nieuwe Bulkretour (in CORE): deze mail gaat alleen naar jou, niet naar de binnendienst.\n\n".$body;
        }

        $gelukt = false;
        $fout = null;
        if (self::mailUit()) {
            $fout = 'Mail staat uit (Beheer).';
        } elseif ($naar) {
            try {
                Mail::raw($body, function ($mail) use ($naar, $onderwerp, $m) {
                    $mail->from(config('mail.from.address'), 'Bulkretour Boels Industrial')->to($naar)->subject($onderwerp);
                    if ($m->melder_email) {
                        $mail->replyTo($m->melder_email, $m->melder_naam);
                    }
                });
                $gelukt = true;
            } catch (\Throwable $e) {
                $fout = mb_substr($e->getMessage(), 0, 500);
                report($e);
            }
        } else {
            $fout = 'Geen geldig ontvangstadres.';
        }
        $m->update(['mail_verstuurd' => $gelukt, 'mail_naar' => implode(', ', $naar), 'mail_fout' => $fout]);

        return $gelukt;
    }
}
