<?php

namespace App\Http\Controllers;

use App\Models\Machine;
use App\Models\MachineSubgroup;
use Illuminate\Http\Request;

/**
 * Artikelen zoeken en bekijken — voor ALLE ingelogde medewerkers
 * (het Materieel-beheer onder /admin blijft alleen voor admins).
 * Zoek op naam of artikelnummer; specificaties komen uit de
 * geüploade subgroeplijst (Excel).
 */
class ArticleController extends Controller
{
    public function index(Request $request)
    {
        $q = trim((string) $request->input('q'));
        $subgroups = collect();
        $machines = null;

        if ($q !== '') {
            $like = '%'.$q.'%';

            $subgroups = MachineSubgroup::with('group')->withCount('machines')
                ->where(fn ($w) => $w
                    ->where('subgroup_number', 'like', $like)
                    ->orWhere('subgroup_name', 'like', $like)
                    ->orWhere('merk', 'like', $like)
                    ->orWhere('type', 'like', $like))
                ->orderBy('subgroup_name')->get();

            $machines = Machine::with('subgroup')
                ->where(fn ($w) => $w
                    ->where('machine_number', 'like', $like)
                    ->orWhere('description', 'like', $like))
                ->orderBy('machine_number')
                ->paginate(25)->withQueryString();
        }

        // Afkoopprijs per subgroep voor de zoekresultaten (Wim 11-12-2026)
        $nrs = $subgroups->pluck('subgroup_number')
            ->merge($machines ? collect($machines->items())->map(fn ($m) => $m->subgroup?->subgroup_number) : [])
            ->filter()->map(fn ($n) => (string) $n)->unique()->values();
        $afkoop = $nrs->isEmpty() ? collect() : \App\Models\BuyoutPrice::whereIn('subgroup', $nrs)->get()->keyBy(fn ($p) => (string) $p->subgroup);

        return view('articles.index', compact('q', 'subgroups', 'machines', 'afkoop'));
    }

    /** Eén uniek materieelnummer — specs via zijn subgroep */
    public function show(Machine $machine)
    {
        $machine->load('subgroup.group');

        return view('articles.show', [
            'machine' => $machine,
            'subgroup' => $machine->subgroup,
            'inHuur' => app(\App\Services\Sap\KlantContext::class)->voorMachine($machine->machine_number),
            'afkoop' => \App\Models\BuyoutPrice::voorNummer($machine->machine_number, $machine->subgroup?->subgroup_number),
        ]);
    }

    /** Artikel op subgroep-niveau: specificaties + bijbehorende nummers */
    public function subgroup(Request $request, MachineSubgroup $subgroup)
    {
        $subgroup->load('group');

        $machines = $subgroup->machines()
            ->orderBy('machine_number')
            ->paginate(50)->withQueryString();

        $afkoop = \App\Models\BuyoutPrice::voorNummer($subgroup->subgroup_number, $subgroup->subgroup_number);

        return view('articles.subgroup', compact('subgroup', 'machines', 'afkoop'));
    }
}
