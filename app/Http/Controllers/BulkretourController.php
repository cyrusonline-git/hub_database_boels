<?php

namespace App\Http\Controllers;

use App\Models\Bulkretour\Artikel;
use App\Models\Bulkretour\Melding;
use App\Models\CoreInstelling;
use App\Services\Bulkretour\Melder;
use App\Services\Bulkretour\OudeAppImport;
use App\Services\Bulkretour\Toegang;
use Illuminate\Http\Request;

/**
 * Bulkretour V2 in CORE (Wim 07-12-2026): expeditie meldt bulk-retouren aan de binnendienst.
 * Zelfde schermen als de oude app (bulkretour.sorai.nl); rollen uit de CORE-app 'bulkretour' (melder, beheerder).
 */
class BulkretourController extends Controller
{
    private function mag(Request $request, string $actie = 'melden'): void
    {
        if (! Toegang::mag($request->user(), $actie)) {
            abort(403, $actie === 'beheer' ? 'Alleen voor de beheerder van Bulkretour.' : 'Je hebt (nog) geen rol in Bulkretour. Vraag een beheerder om de rol "Bulkretour melden".');
        }
    }

    public function index(Request $request)
    {
        $this->mag($request);
        $u = $request->user();
        $alleenMijn = $request->query('mijn') === '1';

        return view('bulkretour.melden', [
            'perCategorie' => Artikel::actief()->gesorteerd()->get()->groupBy('categorie'),
            'meldingen' => Melding::query()->withCount('regels')->withSum('regels as stuks', 'aantal')->with('regels')
                ->when($alleenMijn, fn ($q) => $q->van($u->email, $u->name))->orderByDesc('id')->limit(15)->get(),
            'alleenMijn' => $alleenMijn,
            'naar' => Melder::ontvangers($u->email),
            'testfase' => Melder::testfase(),
            'magBeheer' => Toegang::mag($u, 'beheer'),
        ]);
    }

    public function verzenden(Request $request, Melder $melder)
    {
        $this->mag($request);
        $d = $request->validate([
            'aantal' => ['nullable', 'array', 'max:500'], 'aantal.*' => ['nullable', 'integer', 'min:0', 'max:99999'],
            'overig_naam' => ['nullable', 'string', 'max:200'], 'overig_aantal' => ['nullable', 'integer', 'min:0', 'max:99999'],
            'project' => ['nullable', 'string', 'max:120'], 'opmerking' => ['nullable', 'string', 'max:2000'],
        ]);
        $u = $request->user();
        $melding = $melder->meld((string) ($u->name ?: $u->email), $u->email, (array) ($d['aantal'] ?? []), $d['overig_naam'] ?? null, $d['overig_aantal'] ?? 0, $d['project'] ?? null, $d['opmerking'] ?? null);

        return redirect()->route('bulkretour.melden')->with('ok', $melding->mail_verstuurd ? '1' : 'mailfout');
    }

    public function nieuwArtikel(Request $request)
    {
        $this->mag($request);
        $d = $request->validate([
            'nieuw_naam' => ['required', 'string', 'max:150'], 'nieuw_subgroep' => ['nullable', 'string', 'max:30'],
            'nieuw_categorie' => ['nullable', 'in:'.implode(',', array_keys(Artikel::CATEGORIEEN))],
        ], ['nieuw_naam.required' => 'Vul een omschrijving in voor het nieuwe bulk-artikel.']);
        $naam = trim($d['nieuw_naam']);
        if (Artikel::actief()->whereRaw('LOWER(naam) = ?', [mb_strtolower($naam)])->exists()) {
            return back()->withErrors(['nieuw_naam' => 'Dit artikel staat al in de lijst.'])->withInput();
        }
        Artikel::create(['naam' => $naam, 'subgroep' => trim((string) ($d['nieuw_subgroep'] ?? '')) ?: null,
            'categorie' => $d['nieuw_categorie'] ?? 'Projecten', 'toegevoegd_door' => $request->user()->name, 'created_at' => now()]);

        return redirect()->route('bulkretour.melden')->with('toegevoegd', $naam);
    }

    public function beheer(Request $request, OudeAppImport $import)
    {
        $this->mag($request, 'beheer');

        return view('bulkretour.beheer', [
            'artikelen' => Artikel::query()->gesorteerd()->get(),
            'mailNaar' => implode('; ', Melder::binnendienst()),
            'testfase' => Melder::testfase(),
            'mailUit' => Melder::mailUit(),
            'oud' => rescue(fn () => $import->voorbeeld(), ['gevonden' => false], false),
            'importLaatst' => CoreInstelling::waarde('bulkretour_import_laatst'),
            'mails' => Melding::orderByDesc('id')->limit(10)->get(['id', 'melder_naam', 'project', 'mail_verstuurd', 'mail_naar', 'mail_fout', 'created_at']),
            'magBeheer' => true,
        ]);
    }

    public function artikel(Request $request, Artikel $artikel)
    {
        $this->mag($request, 'beheer');
        $actief = $request->boolean('actief');
        $artikel->update(['actief' => $actief]);

        return back()->with('status', $artikel->naam.($actief ? ' staat weer in de lijst.' : ' is uit de lijst gehaald.'));
    }

    public function instellingen(Request $request)
    {
        $this->mag($request, 'beheer');
        $d = $request->validate(['mail_naar' => ['required', 'string', 'max:500']]);
        $adressen = array_values(array_filter(preg_split('/[;,\s]+/', $d['mail_naar']) ?: []));
        foreach ($adressen as $a) {
            if (! filter_var($a, FILTER_VALIDATE_EMAIL)) {
                return back()->withErrors(['mail_naar' => "\"{$a}\" is geen geldig e-mailadres."])->withInput();
            }
        }
        CoreInstelling::zet('bulkretour_mail_naar', implode(';', $adressen));
        CoreInstelling::zet('bulkretour_testfase', $request->boolean('testfase') ? '1' : '0');
        CoreInstelling::zet('bulkretour_mail_uit', $request->boolean('mail_uit') ? '1' : '0');

        return back()->with('status', 'Instellingen opgeslagen.');
    }

    public function importeer(Request $request, OudeAppImport $import)
    {
        $this->mag($request, 'beheer');
        $request->validate(['bevestig' => ['accepted']], ['bevestig.accepted' => 'Vink aan dat de huidige gegevens vervangen mogen worden.']);
        $r = $import->importeer();

        return back()->with('status', "Overgenomen uit de oude app: {$r['artikelen']} artikelen, {$r['meldingen']} meldingen en {$r['regels']} regels.");
    }
}
