<?php

namespace App\Services\Bulkretour;

use App\Models\CoreInstelling;
use Illuminate\Support\Facades\DB;
use PDO;

/**
 * Importeert de artikellijst en alle meldingen uit de oude Bulkretour-app (bulkretour.sorai.nl, SQLite in data/)
 * met behoud van de ID's. De oude database wordt ALLEEN GELEZEN (query_only) en nooit gewijzigd.
 * Een import vervangt wat er in deze app staat (testmeldingen uit de testfase gaan dus weg).
 */
class OudeAppImport
{
    public static function pad(): ?string
    {
        $kandidaten = array_filter([
            config('bulkretour.oude_db'),
            \App\Vraagbaak\DataBrug::domainsDir().'/bulkretour.sorai.nl/public_html/data/bulkretour.sqlite',
        ]);
        foreach ($kandidaten as $p) {
            if (is_file($p) && filesize($p) > 0) {
                return realpath($p);
            }
        }

        return null;
    }

    private function bron(string $pad): PDO
    {
        $pdo = new PDO('sqlite:'.$pad, null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);
        $pdo->exec('PRAGMA query_only = ON');
        $pdo->exec('PRAGMA busy_timeout = 5000');

        return $pdo;
    }

    /** Wat staat er in de oude database (zonder iets te doen)? */
    public function voorbeeld(?string $pad = null): array
    {
        $pad ??= self::pad();
        if (! $pad) {
            return ['gevonden' => false];
        }
        $pdo = $this->bron($pad);
        $tel = fn ($sql) => (int) $pdo->query($sql)->fetchColumn();

        return ['gevonden' => true, 'pad' => $pad,
            'artikelen' => $tel('SELECT count(*) FROM artikelen'), 'actief' => $tel('SELECT count(*) FROM artikelen WHERE actief = 1'),
            'meldingen' => $tel('SELECT count(*) FROM meldingen'), 'regels' => $tel('SELECT count(*) FROM melding_regels'),
            'laatste' => $pdo->query('SELECT max(created_at) FROM meldingen')->fetchColumn() ?: null];
    }

    public function importeer(?string $pad = null): array
    {
        $pad ??= self::pad();
        abort_unless($pad, 422, 'De database van de oude Bulkretour-app is niet gevonden.');
        $pdo = $this->bron($pad);
        $artikelen = $pdo->query('SELECT * FROM artikelen ORDER BY id')->fetchAll();
        $meldingen = $pdo->query('SELECT * FROM meldingen ORDER BY id')->fetchAll();
        $regels = $pdo->query('SELECT * FROM melding_regels ORDER BY id')->fetchAll();

        DB::transaction(function () use ($artikelen, $meldingen, $regels) {
            DB::table('bulkretour_melding_regels')->delete();
            DB::table('bulkretour_meldingen')->delete();
            DB::table('bulkretour_artikelen')->delete();
            foreach (array_chunk($artikelen, 200) as $deel) {
                DB::table('bulkretour_artikelen')->insert(array_map(fn ($a) => ['id' => (int) $a['id'], 'naam' => (string) $a['naam'], 'subgroep' => $a['subgroep'] ?: null,
                    'categorie' => $a['categorie'] === 'Meszekeringen' ? 'Meszekeringen' : 'Projecten', 'actief' => (int) $a['actief'] === 1,
                    'toegevoegd_door' => $a['toegevoegd_door'], 'created_at' => $a['created_at']], $deel));
            }
            foreach (array_chunk($meldingen, 200) as $deel) {
                DB::table('bulkretour_meldingen')->insert(array_map(fn ($m) => ['id' => (int) $m['id'], 'melder_naam' => (string) $m['melder_naam'], 'melder_email' => $m['melder_email'] ?: null,
                    'project' => $m['project'] ?: null, 'opmerking' => $m['opmerking'] ?: null, 'mail_verstuurd' => (int) $m['mail_verstuurd'] === 1,
                    'mail_naar' => null, 'created_at' => $m['created_at']], $deel));
            }
            $bekend = array_flip(array_map(fn ($m) => (int) $m['id'], $meldingen));
            foreach (array_chunk(array_filter($regels, fn ($r) => isset($bekend[(int) $r['melding_id']])), 200) as $deel) {
                DB::table('bulkretour_melding_regels')->insert(array_map(fn ($r) => ['id' => (int) $r['id'], 'melding_id' => (int) $r['melding_id'], 'artikel_naam' => (string) $r['artikel_naam'],
                    'subgroep' => $r['subgroep'] ?: null, 'aantal' => max(0, (int) $r['aantal']), 'is_overig' => (int) $r['is_overig'] === 1], $deel));
            }
        });
        CoreInstelling::zet('bulkretour_import_laatst', now()->toDateTimeString());

        return ['artikelen' => count($artikelen), 'meldingen' => count($meldingen), 'regels' => DB::table('bulkretour_melding_regels')->count()];
    }
}
