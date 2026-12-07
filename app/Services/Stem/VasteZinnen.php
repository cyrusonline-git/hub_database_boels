<?php

namespace App\Services\Stem;

/**
 * Vaste zinnen van Nova (Wim 07-12-2026): de zinnen die Nova het vaakst zegt, plus de vaste stukken van de dagstart en
 * de getallen 0–120 als losse woorden. Met de knop "Vaste zinnen aanmaken" (beheer → Stemassistent) worden ze één keer
 * bij ElevenLabs gemaakt en bewaard; daarna kosten ze nooit meer credits. De dagstart wordt uit deze stukken opgebouwd,
 * zodat alleen een nieuw getal of een nieuw actielabel nog iets kost.
 *
 * Let op: de tekst moet exact gelijk zijn aan wat de browser naar /stem/spreek stuurt (na voorStem(), dus getallen als woord).
 */
class VasteZinnen
{
    public const GETALLEN_TOT = 120;

    /** Getal als Nederlands woord — exact gelijk aan getalNL() in stem/_nova.blade.php. */
    public static function getal(int $n): string
    {
        $een = ['nul', 'een', 'twee', 'drie', 'vier', 'vijf', 'zes', 'zeven', 'acht', 'negen', 'tien', 'elf', 'twaalf', 'dertien', 'veertien', 'vijftien', 'zestien', 'zeventien', 'achttien', 'negentien'];
        $tien = ['', '', 'twintig', 'dertig', 'veertig', 'vijftig', 'zestig', 'zeventig', 'tachtig', 'negentig'];
        $onder100 = fn (int $x) => $x < 20 ? $een[$x] : ($x % 10 ? $een[$x % 10].(preg_match('/e$/', $een[$x % 10]) ? 'ën' : 'en').$tien[intdiv($x, 10)] : $tien[intdiv($x, 10)]);
        $onder1000 = function (int $x) use ($een, $onder100) {
            $h = intdiv($x, 100);
            $r = $x % 100;

            return ($h ? ($h > 1 ? $een[$h] : '').'honderd' : '').($r ? $onder100($r) : ($h ? '' : 'nul'));
        };
        if ($n <= 0) {
            return 'nul';
        }
        if ($n >= 1000000000) {
            return (string) $n;
        }
        $mil = intdiv($n, 1000000);
        $dz = intdiv($n % 1000000, 1000);
        $rest = $n % 1000;
        $delen = [];
        if ($mil) {
            $delen[] = ($mil > 1 ? $onder1000($mil).' ' : 'één ').'miljoen';
        }
        if ($dz) {
            $delen[] = ($dz > 1 ? $onder1000($dz) : '').'duizend';
        }
        if ($rest) {
            $delen[] = $onder1000($rest);
        }
        $uit = implode(' ', $delen);

        return $uit === 'een' ? 'één' : $uit;
    }

    /** Losse vaste zinnen die Nova letterlijk zo uitspreekt (NL en EN). */
    public const ZINNEN = [
        // Nova zelf
        'Even kijken.', 'Let me check.', 'Ja?', 'Yes?', 'Graag gedaan.', "You're welcome.",
        'Goedendag, Wim. Waarmee kan ik helpen?', 'Good day, Wim. How can I help?',
        'Begrepen. Ik luister niet meer.', 'Understood. I have stopped listening.',
        'Ik spreek nu Nederlands.', 'I will speak English now.',
        'Het werkplaatsbord staat open.', 'Hier is het werk van vandaag.', 'De ophaallijst staat open.', 'De factuurrun staat open.',
        'PO-bewaking staat open.', 'Alle data is actueel.', 'Dashboard staat open.', 'Planning staat open.', 'Planbord staat open.',
        'Voorraadcheck staat open.', 'Stockplanner staat open.', 'In huur staat open.', 'AVI staat open.', 'Offertes staat open.',
        // Antwoorden van het brein als het niet lukt
        'Daar kan ik je niet mee helpen.', 'Dat weet ik niet.', 'Ik kan mijn brein nu niet bereiken. Probeer het later nog eens.',
        'Ik heb mijn daglimiet voor lastige vragen bereikt.',
        // Dagstart (vaste stukken; getallen apart)
        'Goedemorgen, Wim.', 'Goedemiddag, Wim.', 'Goedenavond, Wim.',
        'Er staan vandaag', 'Er staat vandaag', 'orders om uit te leveren, waarvan', 'order om uit te leveren, waarvan',
        'volledig gepickt door de expeditie.', 'Er staan vandaag geen orders om uit te leveren.',
        'Morgen staan er', 'Morgen staat er', 'orders gepland.', 'order gepland.',
        'Er wachten', 'Er wacht', 'accounts op activatie.', 'account op activatie.',
        'Let op:', 'Verder staat er niets bijzonders open. Een goede dag gewenst.',
        'ophalingen zijn te laat,', 'ophalingen zijn te laat.', 'ophaling is te laat,', 'ophaling is te laat.',
        'orders hebben geen klantreferentie,', 'orders hebben geen klantreferentie.', 'order heeft geen klantreferentie,', 'order heeft geen klantreferentie.',
        'orders staan niet op de scanner,', 'orders staan niet op de scanner.', 'order staat niet op de scanner,', 'order staat niet op de scanner.',
        'contracten uit de factuurrun zonder reden,', 'contracten uit de factuurrun zonder reden.', 'contract uit de factuurrun zonder reden,', 'contract uit de factuurrun zonder reden.',
    ];

    /** Alles wat de knop aanmaakt: zinnen + getallen. */
    public static function lijst(): array
    {
        $getallen = array_map(fn ($n) => self::getal($n), range(0, self::GETALLEN_TOT));

        return array_values(array_unique(array_merge(self::ZINNEN, $getallen)));
    }
}
