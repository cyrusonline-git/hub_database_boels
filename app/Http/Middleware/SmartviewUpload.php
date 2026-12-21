<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Smartviews uploaden (Wim 21-12-2026): de uploads zijn voor de Dashboard-app, dus beheer (super-admin/administrator)
 * én iedereen met toegang tot de Dashboard-app (binnendienst). De rest niet. Toegang regel je in Beheer → Rollen
 * (rollen van de app Dashboard) — dezelfde toegang als de tegel op het CORE-dashboard.
 */
class SmartviewUpload
{
    public static function mag($user): bool
    {
        if (! $user) {
            return false;
        }
        if ($user->is_super_admin || $user->hasRole(['super-admin', 'administrator'])) {
            return true;
        }
        static $cache = [];

        return $cache[$user->id] ??= $user->applications()->contains('slug', 'dashboard');
    }

    public function handle(Request $request, Closure $next): Response
    {
        if (! self::mag($request->user())) {
            abort(403, 'Geen toegang: uploaden kan alleen met toegang tot de Dashboard-app.');
        }

        return $next($request);
    }
}
