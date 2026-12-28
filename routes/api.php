<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// Boels CORE als identity provider.
// Child-apps gebruiken deze endpoints om user-info + rechten op te halen.
// Beschikbaar via sessie-cookie (cross-subdomein .sorai.nl) OF Sanctum tokens.

// Interne data-toegang voor child-apps op dezelfde server (geen gebruikers-
// sessie nodig — bv. klanten zoeken terwijl iemand lokaal is ingelogd in de
// app). Alleen bereikbaar vanaf de eigen server, net als de core-users.php
// conventie in de apps.
// Alle interne koppelingen: sleutel (X-Core-Intern) of — tijdens de overgang — de eigen server. Zie InternToegang.
Route::middleware('intern')->group(function () {
    Route::get('/internal/customers', function (Request $request) {
        return app(\App\Http\Controllers\Api\DataController::class)->customers($request);
    });

    // Afkoopprijzen per subgroep voor child-apps op dezelfde server (zelfde IP-guard).
    Route::get('/internal/afkoopprijzen', function (Request $request) {
        return app(\App\Http\Controllers\Api\AfkoopController::class)->index($request);
    });

    // Materieellijst (producttypes/subgroepen) voor child-apps op dezelfde
    // server — o.a. de artikel-zoeker van de offerte-app. Zelfde IP-guard.
    Route::get('/internal/subgroups', function (Request $request) {

        $q = trim((string) $request->input('q'));
        if (mb_strlen($q) < 2) {
            return [];
        }
        $like = '%'.$q.'%';

        return \App\Models\MachineSubgroup::query()
            ->where(fn ($w) => $w
                ->where('subgroup_number', 'like', $like)
                ->orWhere('subgroup_name', 'like', $like)
                ->orWhere('merk', 'like', $like)
                ->orWhere('type', 'like', $like))
            ->orderBy('subgroup_name')
            ->limit(intval($request->input('limit', 20)))
            ->get(['subgroup_number', 'subgroup_name', 'merk', 'type']);
    });

    // Transporttarief voor de transportplanner (planning.sorai.nl) op dezelfde server.
    // Zelfde IP-guard. Geeft kosten (inkoop) + verkoop (klant-tarief) voor een postcode +
    // wagentype + periode, uit de centrale transport_settings (zie TransportTarief-service).
    Route::get('/internal/transport-tarief', function (Request $request) {
        return \App\Services\TransportTarief::bereken(
            $request->input('postcode', ''),
            (int) $request->input('middel', 0),
            (int) $request->input('periode', 0),
            $request->input('jaar') ?: null,
            $request->input('maand') ?: null
        );
    });

    // De 16 wagentypes + periodes, zodat de planner ze kan tonen (voertuig-koppeling, aanvraag).
    Route::get('/internal/transport-middelen', function (Request $request) {
        return \App\Services\TransportTarief::middelen();
    });

    // Inhuur-app (inhuur.sorai.nl, zelfde server): welke contracten staan in de nieuwste WOW (alle depots)? Voor de
    // afstemming "contract afgesloten in InspHire, maar nog open in de inhuur-app". Alleen contractnummers. Zelfde IP-guard.
    Route::get('/internal/wow-contracten', function (Request $request) {

        return app(\App\Services\Sap\HireData::class)->wowContracten();
    });

    // Waar stond deze machine in huur (WOW)? Voor de schade-app op dezelfde server: vult bij het scannen van een
    // schade contract, klant en projectnummer in. Zelfde IP-guard; geeft alleen de benodigde velden terug.
    Route::get('/internal/hire/machines/{nummer}', function (Request $request, string $nummer) {

        return app(\App\Services\Sap\HireData::class)->machineVoorSchade($nummer);
    })->where('nummer', '[A-Za-z0-9\-\s]{3,30}');

    // Klantportaal (Shell, shell.sorai.nl): ophaalplanning (WOW To Collect) en nog te leveren regels (3.4) voor één klant,
    // op debiteurnummers (?debiteuren=1,2) en/of naamdeel (?naam=shell). Zonder tarieven/pickstand. Zelfde IP-guard.
    Route::get('/internal/klant-projecten', function (Request $request) {
        $naam = (string) $request->input('naam', '');
        abort_if($naam !== '' && mb_strlen(trim($naam)) < 4, 422, 'naam: minimaal 4 tekens');

        return app(\App\Services\Sap\KlantProjecten::class)->voorKlant($naam, array_slice(explode(',', (string) $request->input('debiteuren', '')), 0, 200));
    });

    // Werkplaatsbord van het dashboard (TV-scherm zonder gebruikerssessie): wat moet de werkplaats nakijken. Zelfde IP-guard.
    Route::get('/internal/werkplaats', function (Request $request) {

        return app(\App\Http\Controllers\Api\VoorraadController::class)->werkplaats($request);
    });

    // Goederen-in (0.05) voor de tankapp: wat moet er nog afgetankt worden? Zelfde IP-guard.
    Route::get('/internal/goederen-in', function (Request $request) {

        return app(\App\Services\Sap\HireData::class)->goederenIn(preg_replace('/\D/', '', (string) $request->input('depot')) ?: null, $request->boolean('diesel'));
    });

    // Afkoopprijs bij een machine- of subgroepnummer (schade-app: total loss of repareren?). Zelfde IP-guard.
    // Offertes uit 3.4 voor de offerte-tool (nabellen/scoren binnendienst), Wim 16-12-2026. POST nummers[] voor de status van bekende offertes.
    Route::match(['get', 'post'], '/internal/offertes', function (Request $request) {
        return app(\App\Services\Sap\Offertes::class)->overzicht('759', (array) $request->input('nummers', []));
    });

    // Pickstand van één contract (zelfde als de dashboard-app) voor de transportplanner (Wim 15-12-2026)
    Route::get('/internal/pickstand/{nr}', function (string $nr) {
        $nr = preg_replace('/\D/', '', $nr);
        $o = $nr !== '' ? app(\App\Services\Sap\PlanningOverzicht::class)->order($nr) : null;
        if (! $o) {
            return response()->json(['gevonden' => false]);
        }
        $r = $o['order'];
        $u = \App\Models\SapUpload::laatste('planning');

        return [
            'gevonden' => true, 'picked' => $r->picked, 'total' => $r->total, 'pick_status' => $r->pick_status, 'nog_te_picken' => $r->nog_te_picken,
            'leverdatum' => $r->delivery_date, 'stand' => $u?->created_at?->toDateTimeString(),
            'regels' => collect($o['regels'])->map(fn ($x) => ['nummer' => $x['item_number'] ?? null, 'omschrijving' => $x['item_description'] ?? null,
                'aantal' => (float) ($x['qty'] ?? 0), 'al_in_huur' => (float) ($x['al_in_huur'] ?? 0), 'te_leveren' => (float) ($x['te_leveren'] ?? 0),
                'niet_pickbaar' => (bool) ($x['niet_pickbaar'] ?? false)])->values(),
        ];
    });

    // Pickstand van meerdere contracten in één keer (planbord transportplanner), Wim 16-12-2026. ?nrs=759…,759…
    Route::get('/internal/pickstanden', function (Request $request) {
        $nrs = array_values(array_unique(array_filter(array_map(fn ($n) => preg_replace('/\D/', '', $n), explode(',', (string) $request->input('nrs', ''))))));
        if (! $nrs) {
            return ['pick' => []];
        }
        $rijen = app(\App\Services\Sap\PlanningOverzicht::class)->rijen(['alles' => 1])->whereIn('order_number', $nrs);
        $uit = [];
        foreach ($rijen as $r) {
            $uit[$r->order_number] = ['status' => $r->pick_status, 'picked' => $r->picked !== null ? (float) $r->picked : null, 'total' => $r->total !== null ? (float) $r->total : null];
        }
        // Geen 8.7-order (pickstand onbekend): uit de 3.4 afleiden — TYPE "Verhuur" = machine toegekend (gepickt), "Groep" = nog niet
        $open = array_values(array_filter($nrs, fn ($n) => ! isset($uit[$n]) || $uit[$n]['status'] === 'onbekend'));
        $r34 = $open ? \App\Models\SapUpload::laatste('reserveringen') : null;
        if ($r34) {
            $tel = [];
            foreach (\App\Models\ReservationLine::where('upload_id', $r34->id)->whereIn('contract_number', $open)->get(['contract_number', 'type', 'qty', 'item_number', 'item_description']) as $l) {
                if (\App\Services\Sap\PlanningOverzicht::isNietPickbaar($l->item_description, $l->item_number, $l->type)) {
                    continue;
                }
                $t = mb_strtolower(trim((string) $l->type));
                if (! in_array($t, ['verhuur', 'groep'], true)) {
                    continue;
                }
                $q = max(1.0, (float) $l->qty);
                $tel[$l->contract_number]['total'] = ($tel[$l->contract_number]['total'] ?? 0) + $q;
                $tel[$l->contract_number]['picked'] = ($tel[$l->contract_number]['picked'] ?? 0) + ($t === 'verhuur' ? $q : 0);
            }
            foreach ($tel as $nr => $x) {
                $uit[$nr] = ['status' => $x['picked'] >= $x['total'] ? 'volledig' : ($x['picked'] > 0 ? 'deels' : 'niets'), 'picked' => $x['picked'], 'total' => $x['total'], 'bron' => '3.4'];
            }
        }

        return ['pick' => $uit, 'stand' => \App\Models\SapUpload::laatste('planning')?->created_at?->toDateTimeString()];
    });

    // QR-code als matrix (Wim 28-12-2026): de transportplanner tekent de rittenlink voor inhuurchauffeurs zelf in PDF/SVG.
    // POST tekst (max 500 tekens) → rijen van 0/1. Geen opslag, geen logging van de inhoud.
    Route::post('/internal/qr', function (Request $request) {
        $tekst = (string) $request->input('tekst', '');
        if ($tekst === '' || mb_strlen($tekst) > 500) {
            return response()->json(['error' => 'tekst ontbreekt of te lang'], 422);
        }
        $m = \BaconQrCode\Encoder\Encoder::encode($tekst, \BaconQrCode\Common\ErrorCorrectionLevel::M(), 'UTF-8')->getMatrix();
        $rijen = [];
        for ($y = 0; $y < $m->getHeight(); $y++) {
            $r = '';
            for ($x = 0; $x < $m->getWidth(); $x++) $r .= $m->get($x, $y) === 1 ? '1' : '0';
            $rijen[] = $r;
        }

        return ['grootte' => $m->getWidth(), 'rijen' => $rijen];
    });

    // Alle contracten van een project met hun referentie (leverschema van de werkvoorbereiding koppelen, Wim 22-12-2026).
    // Bronnen: 8.A (project_number, their_ref), WOW (project_number, your_reference), 3.4 (customer_reference, leverdatum).
    Route::get('/internal/project-contracten', function (Request $request) {
        $project = preg_replace('/\D/', '', (string) $request->input('project', ''));
        if ($project === '') {
            return ['contracten' => []];
        }
        $DB = \Illuminate\Support\Facades\DB::class;
        $pl = \App\Models\SapUpload::laatste('planning_regels');
        $wow = \App\Models\SapUpload::laatste('wow');
        $res = \App\Models\SapUpload::laatste('reserveringen');
        $c = [];
        if ($pl) {
            foreach ($DB::table('planning_lines')->where('upload_id', $pl->id)->where('project_number', $project)
                ->selectRaw('contract_number, MAX(their_ref) ref, MAX(customer_name) klant, MIN(delivery_date) datum')->groupBy('contract_number')->get() as $r) {
                $c[(string) $r->contract_number] = ['contract' => (string) $r->contract_number, 'referentie' => $r->ref, 'klant' => $r->klant, 'leverdatum' => $r->datum ? substr((string) $r->datum, 0, 10) : null, 'bron' => ['8.A']];
            }
        }
        if ($wow) {
            foreach ($DB::table('hire_lines')->where('upload_id', $wow->id)->where('project_number', $project)
                ->selectRaw('contract_number, MAX(your_reference) ref, MAX(customer_name) klant')->groupBy('contract_number')->get() as $r) {
                $k = (string) $r->contract_number;
                $c[$k] ??= ['contract' => $k, 'referentie' => null, 'klant' => $r->klant, 'leverdatum' => null, 'bron' => []];
                $c[$k]['referentie'] = $c[$k]['referentie'] ?: $r->ref;
                $c[$k]['bron'][] = 'WOW';
                $c[$k]['in_huur'] = true;
            }
        }
        if ($res && $c) {
            foreach ($DB::table('reservation_lines')->where('upload_id', $res->id)->whereIn('contract_number', array_keys($c))
                ->selectRaw('contract_number, MAX(customer_reference) ref, MIN(COALESCE(item_delivery_date, delivery_date)) datum')->groupBy('contract_number')->get() as $r) {
                $k = (string) $r->contract_number;
                if ($r->ref) $c[$k]['referentie'] = $r->ref;   // 3.4 is het meest actueel
                if ($r->datum) $c[$k]['leverdatum'] = substr((string) $r->datum, 0, 10);
                $c[$k]['bron'][] = '3.4';
            }
        }
        ksort($c);

        return ['project' => $project, 'contracten' => array_values($c)];
    });

    // Containers die op de contracten van een project staan (Wim 22-12-2026: "de containernummers komen uit het contract").
    // Leveren: 3.4-regels (TYPE Verhuur = toegekend machinenummer; Groep = nog niet toegekend, alleen subgroep + aantal).
    // Retour: wat volgens de WOW nog in huur staat. Alleen regels met container/kooi in de omschrijving.
    Route::get('/internal/project-containers', function (Request $request) {
        $nrs = array_values(array_filter(array_map(fn ($n) => preg_replace('/\D/', '', $n), explode(',', (string) $request->input('contracten', '')))));
        $nrs = array_slice($nrs, 0, 300);
        $retour = $request->input('richting') === 'retour';
        $uit = [];
        if (! $nrs) {
            return ['containers' => []];
        }
        $isContainer = fn ($q) => $q->where(fn ($x) => $x->where('item_description', 'like', '%container%')->orWhere('item_description', 'like', '%kooi%'));
        if ($retour) {
            $wow = \App\Models\SapUpload::laatste('wow');
            if ($wow) {
                foreach (\Illuminate\Support\Facades\DB::table('hire_lines')->where('upload_id', $wow->id)->whereIn('contract_number', $nrs)->where($isContainer)
                    ->get(['contract_number', 'item_number', 'item_description', 'qty_out', 'status']) as $h) {
                    $uit[] = ['nummer' => (string) $h->item_number, 'omschrijving' => trim((string) $h->item_description, ' ,'), 'contract' => (string) $h->contract_number,
                        'toegekend' => true, 'aantal' => (float) $h->qty_out, 'bron' => 'wow', 'status' => $h->status];
                }
            }

            return ['containers' => $uit];
        }
        $r = \App\Models\SapUpload::laatste('reserveringen');
        if ($r) {
            foreach (\Illuminate\Support\Facades\DB::table('reservation_lines')->where('upload_id', $r->id)->whereIn('contract_number', $nrs)->where($isContainer)
                ->get(['contract_number', 'item_number', 'item_description', 'qty', 'type']) as $l) {
                $verhuur = mb_strtolower(trim((string) $l->type)) === 'verhuur';
                $uit[] = ['nummer' => $verhuur ? (string) $l->item_number : null, 'subgroep' => $verhuur ? null : (string) $l->item_number,
                    'omschrijving' => trim((string) $l->item_description, ' ,'), 'contract' => (string) $l->contract_number, 'toegekend' => $verhuur,
                    'aantal' => (float) $l->qty, 'bron' => '3.4'];
            }
        }

        return ['containers' => $uit];
    });

    // Containers uit de vloot voor het projectlaadplan van de transportplanner (Wim 22-12-2026): vaste machinenummers,
    // status, stellingplaats en het contract waar hij aan hangt (3.4 'Verhuur' nog niet geleverd, of uitstaand in de WOW).
    Route::get('/internal/containers', function (Request $request) {
        $depot = preg_replace('/\D/', '', (string) $request->input('depot', '759')) ?: '759';
        $q = trim((string) $request->input('q', ''));
        $v = \App\Models\SapUpload::laatste('vloot');
        if (! $v) {
            return ['containers' => [], 'stand' => null];
        }
        $rijen = \Illuminate\Support\Facades\DB::table('fleet_items')->where('upload_id', $v->id)->where('depot', $depot)
            ->where(fn ($x) => $x->where('item_description', 'like', '%container%')->orWhere('item_description', 'like', '%kooi%'))
            ->when($q !== '', fn ($x) => $x->where(fn ($y) => $y->where('item_number', 'like', "%$q%")->orWhere('item_description', 'like', "%$q%")))
            ->orderByRaw("CASE status_key WHEN 'beschikbaar' THEN 0 WHEN 'verhuurd' THEN 1 ELSE 2 END")->orderBy('item_number')->limit(300)
            ->get(['item_number', 'item_description', 'status', 'status_key', 'location']);
        $vast = app(\App\Services\Sap\VoorraadCheck::class)->vastAanContract();
        $wow = \App\Models\SapUpload::laatste('wow');
        $uit = [];
        if ($wow && $rijen->isNotEmpty()) {
            foreach (\Illuminate\Support\Facades\DB::table('hire_lines')->where('upload_id', $wow->id)->whereIn('item_number', $rijen->pluck('item_number')->all())->get(['item_number', 'contract_number', 'customer_name']) as $h) {
                $uit[(string) $h->item_number] = ['contract' => (string) $h->contract_number, 'klant' => $h->customer_name];
            }
        }

        return ['stand' => $v->created_at?->toDateTimeString(), 'containers' => $rijen->map(fn ($r) => [
            'nummer' => (string) $r->item_number, 'omschrijving' => trim((string) $r->item_description, " ,"), 'status' => $r->status_key, 'status_tekst' => $r->status,
            'plek' => $r->location, 'contract' => $vast[(string) $r->item_number] ?? ($uit[(string) $r->item_number]['contract'] ?? null),
            'klant' => $uit[(string) $r->item_number]['klant'] ?? null, 'in_huur' => isset($uit[(string) $r->item_number]),
        ])->values()];
    });

    // Depottransfer (8.7) voor het aanvraagformulier van de transportplanner (Wim 16-12-2026)
    Route::get('/internal/transfer/{nr}', function (string $nr) {
        return app(\App\Services\Sap\Leveringen::class)->transfer($nr);
    });

    // Eén contract voor het aanvraagformulier van de transportplanner (Wim 16-12-2026)
    Route::get('/internal/contract/{nr}', function (string $nr) {
        return app(\App\Services\Sap\Leveringen::class)->contract($nr);
    });

    // Aankomende leveringen uit 3.4 / 8.A / WOW voor de transportplanner (Wim 15-12-2026). ?vanaf=Y-m-d&dagen=14
    Route::get('/internal/leveringen', function (Request $request) {
        return app(\App\Services\Sap\Leveringen::class)->lijst($request->input('vanaf'), (int) $request->input('dagen', 14));
    });

    Route::get('/internal/afkoopprijs', function (Request $request) {

        return \App\Models\BuyoutPrice::voorNummer($request->input('nummer'), $request->input('subgroep'));
    });

    // Organisatiestructuur (incl. afdelingen + adres per vestiging) voor child-apps op dezelfde server, zonder
    // gebruikerssessie — o.a. de schade-app synchroniseert hiermee haar vestigingen. Zelfde IP-guard.
    Route::get('/internal/infrastructure', function (Request $request) {

        return [
            'afdelingen' => config('boels.afdelingen', []),
            'units' => \App\Models\BusinessUnit::with('areas.depots')->orderBy('sort_order')->orderBy('name')->get()
                ->map(fn ($u) => [
                    'name' => $u->name,
                    'areas' => $u->areas->map(fn ($a) => [
                        'id' => $a->id,
                        'name' => $a->name,
                        'country' => $a->country,
                        'depots' => $a->depots->map(fn ($d) => $d->apiGegevens())->values(),
                    ])->values(),
                ])->values(),
        ];
    });
});

// Notificatie-tellers voor de dashboard-tegels. Child-apps melden hier
// (server-to-server, met hun eigen sync_key uit CORE Admin > Applicaties)
// het absolute aantal openstaande items per medewerker. De app bepaalt
// zelf wat "nieuw" is; 0 melden haalt het bolletje weg.
//
//   POST /api/badge  { app: "tankapp", k: "<sync_key>", email: "x@boels.nl", count: 1 }
//   of in bulk:      { app, k, items: [ { email, count }, ... ] }
Route::post('/badge', [\App\Http\Controllers\Api\BadgeController::class, 'store'])->middleware('throttle:120,1');
Route::post('/internal/badge', [\App\Http\Controllers\Api\BadgeController::class, 'storeInternal'])->middleware(['intern', 'throttle:120,1']);

Route::middleware('auth:sanctum')->group(function () {

    // Volledig profiel — child-apps cachen dit per request
    Route::get('/me', function (Request $request) {
        $u = $request->user();

        // Vangnet: staan er geen toegangslijsten op het login-account
        // (super-admins bijvoorbeeld), gebruik dan het depot/de area van
        // de gekoppelde MEDEWERKERKAART — zo krijgen child-apps altijd
        // een thuisdepot mee voor dashboards en nieuwe aanvragen.
        $areas = $u->allowed_areas ?? [];
        $depots = $u->allowed_depots ?? [];
        if (empty($areas) && $u->employee?->area) {
            $areas = [$u->employee->area];
        }
        if (empty($depots) && $u->employee?->depot) {
            $depots = [$u->employee->depot];
        }

        return [
            'id' => $u->id,
            'name' => $u->name,
            'email' => $u->email,
            'is_super_admin' => $u->is_super_admin,
            'status' => $u->status,
            'employee_id' => $u->employee_id,
            'allowed_areas' => $areas,
            'allowed_depots' => $depots,
            'allowed_countries' => $u->allowed_countries ?? [],
            // Afdelingen van het (eerste) thuisdepot, zodat apps weten welke flow er geldt
            'depot_departments' => ($thuis = $depots ? \App\Models\OrgDepot::where('name', $depots[0])->first() : null)?->afdelingen() ?? [],
            'roles' => $u->roles->pluck('slug'),
            'permissions' => $u->permissions()->pluck('key'),
        ];
    });

    // Lijst applicaties waar deze user in mag (al area-gefilterd)
    Route::get('/applications', function (Request $request) {
        return $request->user()->applications()->values();
    });

    // Snelle permissie-check voor child-apps
    Route::get('/can/{permission}', function (Request $request, string $permission) {
        return ['allowed' => $request->user()->hasPermission($permission)];
    });

    // Rollen + permissies van de ingelogde user BINNEN één app.
    // Child-apps regelen hun eigen rollen: maak in CORE Admin rollen aan
    // met die app als applicatie, en vraag ze hier op.
    Route::get('/access/{appSlug}', function (Request $request, string $appSlug) {
        $app = \App\Models\Application::where('slug', $appSlug)->first();
        abort_unless($app, 404, 'Onbekende applicatie.');
        $u = $request->user();

        $roles = $u->roles()
            ->where(fn ($q) => $q->whereNull('application_id')->orWhere('application_id', $app->id))
            ->get(['roles.id', 'roles.name', 'roles.slug', 'roles.application_id']);

        $permissions = $u->is_super_admin
            ? \App\Models\Permission::where(fn ($q) => $q->whereNull('application_id')->orWhere('application_id', $app->id))->pluck('key')
            : $u->permissions()
                ->where(fn ($q) => $q->whereNull('application_id')->orWhere('application_id', $app->id))
                ->pluck('key');

        return [
            'app' => $app->slug,
            'is_super_admin' => $u->is_super_admin,
            'roles' => $roles->map(fn ($r) => [
                'slug' => $r->slug,
                'name' => $r->name,
                'scope' => $r->application_id ? 'app' : 'platform',
            ]),
            'permissions' => $permissions,
        ] + ($u->is_super_admin ? [
            // Super-admin: alle rollen van deze app (extra veld; 'roles' blijft de expliciet aangevinkte rollen,
            // zodat bestaande apps die daarop hun rolkeuze baseren niet veranderen).
            'app_roles' => \App\Models\Role::where('application_id', $app->id)->orderBy('id')->get(['slug', 'name'])
                ->map(fn ($r) => ['slug' => $r->slug, 'name' => $r->name, 'scope' => 'app'])->values(),
        ] : []);
    });

    // Alle CORE-gebruikers die een rol hebben BINNEN één app (plus de
    // super-admins), zodat een child-app zijn toegangsbeheer vooraf kan
    // vullen/spiegelen vanuit CORE — CORE is leidend. Alleen op te vragen
    // door een super-admin of een app-beheerder (rol admin/superadmin in
    // die app). Geen wachtwoorden, geen permissies.
    Route::get('/app-users/{appSlug}', function (Request $request, string $appSlug) {
        $app = \App\Models\Application::where('slug', $appSlug)->first();
        abort_unless($app, 404, 'Onbekende applicatie.');
        $u = $request->user();

        $isAppBeheerder = $u->roles()
            ->where('application_id', $app->id)
            ->whereIn('slug', ['admin', 'superadmin', 'super-admin'])
            ->exists();
        abort_unless($u->is_super_admin || $isAppBeheerder, 403, 'Alleen voor beheerders van deze app.');

        $users = \App\Models\User::query()
            ->where('status', '!=', \App\Models\User::STATUS_DISABLED)
            ->where(function ($q) use ($app) {
                $q->where('is_super_admin', true)
                  ->orWhereIn('id', function ($sub) use ($app) {
                      $sub->select('user_id')->from('user_roles')
                          ->whereIn('role_id', function ($r) use ($app) {
                              $r->select('id')->from('roles')
                                ->where('application_id', $app->id)
                                ->whereNull('deleted_at');
                          });
                  });
            })
            ->with(['roles' => fn ($q) => $q->where('application_id', $app->id)])
            ->orderBy('name')
            ->get();

        return [
            'app' => $app->slug,
            'users' => $users->map(fn ($x) => [
                'id' => $x->id,
                'name' => $x->name,
                'email' => $x->email,
                'status' => $x->status,
                'is_super_admin' => (bool) $x->is_super_admin,
                'roles' => $x->roles->pluck('slug')->values(),
            ])->values(),
        ];
    });

    // Organisatiestructuur: business unit > area > depot — voor alle apps
    Route::get('/infrastructure', function () {
        return \App\Models\BusinessUnit::with('areas.depots')
            ->orderBy('sort_order')->orderBy('name')->get()
            ->map(fn ($u) => [
                'name' => $u->name,
                'areas' => $u->areas->map(fn ($a) => [
                    'name' => $a->name,
                    'country' => $a->country,
                    'depots' => $a->depots->map(fn ($d) => $d->apiGegevens())->values(),
                ])->values(),
            ]);
    });

    // ---- Read-only data-API: klanten, materieel, personeel ----
    Route::get('/customers', [\App\Http\Controllers\Api\DataController::class, 'customers']);
    Route::get('/afkoopprijzen', [\App\Http\Controllers\Api\AfkoopController::class, 'index']);            // ?subgroups=74046,81548
    Route::get('/afkoopprijzen/{subgroep}', [\App\Http\Controllers\Api\AfkoopController::class, 'show']);
    Route::get('/customers/{number}', [\App\Http\Controllers\Api\DataController::class, 'customer']);
    Route::get('/machines', [\App\Http\Controllers\Api\DataController::class, 'machines']);
    Route::get('/machines/{number}', [\App\Http\Controllers\Api\DataController::class, 'machine']);
    Route::get('/subgroups/{number}', [\App\Http\Controllers\Api\DataController::class, 'subgroup']);
    Route::get('/employees', [\App\Http\Controllers\Api\DataController::class, 'employees']);

    // ---- SAP-data (Beheer → Uploads SAP): laatste snapshot per bestandssoort ----
    Route::get('/sap/uploads', [\App\Http\Controllers\Api\SapController::class, 'uploads']);
    Route::get('/hire/summary', [\App\Http\Controllers\Api\SapController::class, 'summary']);            // weekhuur/AVI per klant en project
    Route::get('/hire/contracts', [\App\Http\Controllers\Api\SapController::class, 'contracts']);        // in huur, per contract
    Route::get('/hire/contracts/{nr}', [\App\Http\Controllers\Api\SapController::class, 'contract']);
    Route::get('/hire/lookup/{nr}', [\App\Http\Controllers\Api\SapController::class, 'lookup']);           // inhuur-app: contract opzoeken
    Route::get('/hire/inhuur', [\App\Http\Controllers\Api\SapController::class, 'inhuur']);               // inhuur-app: inhuurartikelen (WOW)
    Route::get('/hire/to-collect', [\App\Http\Controllers\Api\SapController::class, 'toCollect']);       // ophaallijst
    Route::get('/hire/machines/{nummer}', [\App\Http\Controllers\Api\SapController::class, 'machine']);  // waar staat deze machine
    Route::get('/hire/invoice-run', [\App\Http\Controllers\Api\SapController::class, 'invoiceRun']);     // uit factuurrun + redenen
    Route::get('/hire/invoice-run/{nr}', [\App\Http\Controllers\Api\SapController::class, 'invoiceRunContract']);
    Route::post('/hire/invoice-run/{nr}/note', [\App\Http\Controllers\Api\SapController::class, 'invoiceRunNote']);
    Route::get('/hire/references', [\App\Http\Controllers\Api\SapController::class, 'references']);      // PO-bewaking: zonder klantreferentie
    Route::post('/hire/references/{nr}/note', [\App\Http\Controllers\Api\SapController::class, 'referenceNote']);
    Route::get('/planning/orders', [\App\Http\Controllers\Api\SapController::class, 'planning']);        // 8.7 + 2.6 samengevoegd
    Route::get('/planning/orders/{nr}', [\App\Http\Controllers\Api\SapController::class, 'planningOrder']);
    Route::post('/planning/orders/{nr}/note', [\App\Http\Controllers\Api\SapController::class, 'planningNote']);
    // Voorraadcheck (3.4 groepsregels × vlootvoorraad) en vloot (meters/werkplaats)
    Route::get('/voorraad/contracten', [\App\Http\Controllers\Api\VoorraadController::class, 'contracten']);
    Route::get('/voorraad/contracten/{nr}', [\App\Http\Controllers\Api\VoorraadController::class, 'contract']);
    Route::get('/voorraad/vraag', [\App\Http\Controllers\Api\VoorraadController::class, 'vraag']);
    Route::get('/voorraad/werkplaats', [\App\Http\Controllers\Api\VoorraadController::class, 'werkplaats']);
    Route::get('/voorraad/planner', [\App\Http\Controllers\Api\VoorraadController::class, 'planner']);
    Route::get('/voorraad/planner/{groep}', [\App\Http\Controllers\Api\VoorraadController::class, 'plannerSubgroep']);
    Route::get('/voorraad/depots', [\App\Http\Controllers\Api\VoorraadController::class, 'depots']);
    Route::get('/vloot/stand', [\App\Http\Controllers\Api\VoorraadController::class, 'stand']);
    Route::get('/vloot/historie', [\App\Http\Controllers\Api\VoorraadController::class, 'historie']);
    Route::get('/vloot/subgroepen', [\App\Http\Controllers\Api\VoorraadController::class, 'subgroepen']);
    Route::get('/vloot/subgroepen/{groep}', [\App\Http\Controllers\Api\VoorraadController::class, 'subgroep']);
    Route::get('/vloot/machines', [\App\Http\Controllers\Api\VoorraadController::class, 'machines']);

    // ---- Cockpit: alles voor het startscherm/managementoverzicht in één keer (5 min cache) ----
    Route::get('/overzicht', function (Request $r) {
        $u = $r->user();
        $appId = \App\Models\Application::where('slug', 'dashboard')->value('id');
        $rollen = $u->is_super_admin ? array_map(fn ($s) => str_replace('-', '_', $s), ['admin']) : $u->roles()->where('application_id', $appId)->pluck('slug')->map(fn ($s) => str_replace('-', '_', $s))->all();
        $manager = $u->is_super_admin || array_intersect($rollen, ['area_manager', 'bu_manager', 'admin']);

        return app(\App\Services\Sap\Overzicht::class)->voor($u, $rollen, (bool) $manager);
    });

    // ---- Acties per persoon: open werk uit alle apps + SAP-signalen ----
    Route::get('/acties', [\App\Http\Controllers\Api\ActiesController::class, 'mijn']);
    Route::get('/acties/alle', [\App\Http\Controllers\Api\ActiesController::class, 'alle']);
});
