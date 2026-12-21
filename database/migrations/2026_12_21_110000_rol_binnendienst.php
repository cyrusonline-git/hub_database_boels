<?php

use Illuminate\Support\Facades\DB;
use Illuminate\Database\Migrations\Migration;

/**
 * CORE-rol "Binnendienst" (Wim 21-12-2026) met het recht "Smartviews uploaden", eenmalig toegekend aan de
 * gebruikers wier medewerkerkaart de functie Binnendienst heeft. Daarna beheren in Beheer → Gebruikers / Rollen.
 * Alleen toevoegen: bestaande rollen en rechten blijven staan.
 */
return new class extends Migration
{
    public function up(): void
    {
        $now = now();
        $rol = DB::table('roles')->whereNull('application_id')->whereNull('deleted_at')->where('slug', 'binnendienst')->value('id');
        if (! $rol) {
            $rol = DB::table('roles')->insertGetId(['name' => 'Binnendienst', 'slug' => 'binnendienst', 'description' => 'Binnendienst: mag o.a. de Smartview-exports uploaden',
                'is_system' => false, 'application_id' => null, 'created_at' => $now, 'updated_at' => $now]);
        }
        $recht = DB::table('permissions')->whereNull('application_id')->where('key', 'smartview.upload')->value('id');
        if ($recht) {
            DB::table('role_permissions')->insertOrIgnore(['role_id' => $rol, 'permission_id' => $recht, 'created_at' => $now, 'updated_at' => $now]);
        }
        $gebruikers = DB::table('users as u')->join('employees as e', 'e.id', '=', 'u.employee_id')
            ->where('e.active', 1)->whereRaw("LOWER(COALESCE(e.function, '')) LIKE '%binnendienst%'")->pluck('u.id');
        foreach ($gebruikers as $u) {
            DB::table('user_roles')->insertOrIgnore(['user_id' => $u, 'role_id' => $rol, 'created_at' => $now, 'updated_at' => $now]);
        }
    }

    public function down(): void
    {
        $rol = DB::table('roles')->whereNull('application_id')->where('slug', 'binnendienst')->value('id');
        if ($rol) {
            DB::table('user_roles')->where('role_id', $rol)->delete();
            DB::table('role_permissions')->where('role_id', $rol)->delete();
            DB::table('roles')->where('id', $rol)->delete();
        }
    }
};
