<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Smartviews uploaden (Wim 21-12-2026): beheer (super-admin/administrator) óf wie het recht
 * "smartview.upload" via een rol heeft (bv. Binnendienst). Instellen in Beheer → Rollen.
 */
class SmartviewUpload
{
    public const RECHT = 'smartview.upload';

    public static function mag($user): bool
    {
        return $user && ($user->is_super_admin || $user->hasRole(['super-admin', 'administrator']) || $user->hasPermission(self::RECHT));
    }

    public function handle(Request $request, Closure $next): Response
    {
        if (! self::mag($request->user())) {
            abort(403, 'Geen toegang (recht "Smartviews uploaden" ontbreekt).');
        }

        return $next($request);
    }
}
