<?php

namespace App\Services\Bulkretour;

use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Wie mag wat in Bulkretour? Rollen van de CORE-app 'bulkretour': melder (melden) en beheerder (alles).
 * CORE-super-admins mogen alles. Zonder rol: geen toegang (de oude app controleerde niets).
 */
class Toegang
{
    public const ROLLEN = ['melder', 'beheerder'];

    /** @return array<int, string> */
    public static function rollen(?User $u): array
    {
        if (! $u) {
            return [];
        }
        if ($u->is_super_admin) {
            return self::ROLLEN;
        }
        $appId = DB::table('applications')->where('slug', 'bulkretour')->value('id');

        return $appId ? $u->roles()->where('roles.application_id', $appId)->pluck('roles.slug')->intersect(self::ROLLEN)->values()->all() : [];
    }

    public static function mag(?User $u, string $actie): bool
    {
        $rollen = self::rollen($u);

        return $actie === 'beheer' ? in_array('beheerder', $rollen, true) : (bool) $rollen;
    }
}
