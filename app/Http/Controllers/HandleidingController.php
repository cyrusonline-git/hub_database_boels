<?php

namespace App\Http\Controllers;

use App\Support\Handleidingen;
use Illuminate\Http\Request;

/**
 * Handleidingen per app en rol (Wim 29-11-2026). Zie App\Support\Handleidingen.
 * Standaard "mijn rollen"; ?alle=1 toont alle rollen van de apps waar je toegang toe hebt.
 */
class HandleidingController extends Controller
{
    public function index(Request $request, ?string $app = null, ?string $doc = null)
    {
        $user = $request->user();
        $alleRollen = $request->boolean('alle');
        $ctx = Handleidingen::context($user);
        $alles = Handleidingen::alles();

        // Boom opbouwen: alleen zichtbare apps en documenten
        $boom = [];
        foreach ($alles as $slug => $a) {
            if (! isset($ctx[$slug])) {
                continue;
            }
            $docs = [];
            foreach ($a['docs'] as $d) {
                if (! Handleidingen::magOpenen($slug, $d, $ctx)) {
                    continue;
                }
                $vanMij = Handleidingen::isVanMij($d, $ctx[$slug]);
                if (! $alleRollen && ! $vanMij) {
                    continue;
                }
                // "jouw rol" alleen bij echte rol-handleidingen, niet bij algemene (alle / iedereen)
                $docs[] = $d + ['vanMij' => $vanMij && ! array_intersect(['alle', 'iedereen'], $d['rollen'])];
            }
            if ($docs) {
                $boom[$slug] = ['slug' => $slug, 'titel' => $a['titel'], 'samenvatting' => $a['samenvatting'],
                    'mijnRollen' => $ctx[$slug]['rollen'], 'docs' => $docs];
            }
        }

        $gekozen = null;
        if ($app !== null) {
            $d = $alles[$app]['docs'][$doc ?? '_app'] ?? null;
            abort_unless($d && Handleidingen::magOpenen($app, $d, $ctx), 404);
            $gekozen = ['app' => $app, 'appTitel' => $alles[$app]['titel'], 'doc' => $d, 'html' => Handleidingen::html($d)];
        }

        return view('handleidingen.index', [
            'boom' => $boom,
            'gekozen' => $gekozen,
            'alleRollen' => $alleRollen,
        ]);
    }
}
