<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Recht "Smartviews uploaden" (Wim 21-12-2026): de binnendienst mag de Smartview-exports in CORE uploaden
 * zonder beheerder te zijn. Platformrecht (geen app); gekoppeld aan de CORE-rol(len) Binnendienst als die bestaan.
 * Aan/uit per rol in Beheer → Rollen (groep "Platform"). Alleen toevoegen, niets wijzigen.
 */
return new class extends Migration
{
    public function up(): void
    {
        $now = now();
        $id = DB::table('permissions')->whereNull('application_id')->where('key', 'smartview.upload')->value('id');
        if (! $id) {
            $id = DB::table('permissions')->insertGetId([
                'application_id' => null, 'key' => 'smartview.upload', 'name' => 'Smartviews uploaden',
                'description' => 'Smartview-exports (3.4, 8.7, 8.A, WOW, factuurrun, vloot …) uploaden via Uploads Smartview. Codes koppelen blijft beheer.',
                'created_at' => $now, 'updated_at' => $now,
            ]);
        }
        $rollen = DB::table('roles')->whereNull('application_id')->whereNull('deleted_at')
            ->where(fn ($q) => $q->where('slug', 'like', '%binnendienst%')->orWhere('name', 'like', '%binnendienst%'))->pluck('id');
        foreach ($rollen as $rol) {
            DB::table('role_permissions')->insertOrIgnore(['role_id' => $rol, 'permission_id' => $id, 'created_at' => $now, 'updated_at' => $now]);
        }
    }

    public function down(): void
    {
        $id = DB::table('permissions')->whereNull('application_id')->where('key', 'smartview.upload')->value('id');
        if ($id) {
            DB::table('role_permissions')->where('permission_id', $id)->delete();
            DB::table('permissions')->where('id', $id)->delete();
        }
    }
};
