<?php

namespace App\Http\Middleware;

use App\Models\CoreInstelling;
use App\Support\InternSleutel;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

/**
 * Toegang tot de interne koppelingen (/api/internal/*), Wim 07-12-2026 — in stappen:
 *  1. met de juiste sleutel (header X-Core-Intern, zie InternSleutel) → altijd toegang;
 *  2. OVERGANG: zonder sleutel maar vanaf de eigen server (de oude IP-controle) → nog toegestaan, maar gelogd
 *     ("intern zonder sleutel"), zodat te zien is welke app nog niet is omgezet;
 *  3. zodra alle apps over zijn: instelling intern_alleen_sleutel = 1 → zonder sleutel geen toegang meer.
 */
class InternToegang
{
    public function handle(Request $request, Closure $next): Response
    {
        $app = substr((string) $request->header('X-Core-App', '?'), 0, 40);
        if (InternSleutel::klopt($request->header(InternSleutel::HEADER))) {
            if (Cache::add('intern_met_sleutel:'.$app.':'.$request->path(), 1, 3600)) {
                Log::info('intern met sleutel', ['app' => $app, 'pad' => $request->path()]);
            }

            return $next($request);
        }

        $eigen = array_filter([$request->server('SERVER_ADDR'), '127.0.0.1', '::1']);
        $vanEigenServer = in_array($request->ip(), $eigen, true);
        if ($vanEigenServer && CoreInstelling::waarde('intern_alleen_sleutel', '0') !== '1') {
            if (Cache::add('intern_zonder_sleutel:'.$request->path(), 1, 3600)) {
                Log::warning('intern zonder sleutel', ['app' => $app, 'pad' => $request->path(), 'agent' => substr((string) $request->userAgent(), 0, 80)]);
            }

            return $next($request);
        }

        abort(403);
    }
}
