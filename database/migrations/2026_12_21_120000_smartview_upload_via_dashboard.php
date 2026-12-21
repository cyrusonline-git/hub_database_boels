<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Wim 21-12-2026: uploaden van Smartviews hoort bij de Dashboard-app → toegang = toegang tot het dashboard
 * (zie App\Http\Middleware\SmartviewUpload). De eerder vandaag aangemaakte CORE-rol "Binnendienst" en het recht
 * "smartview.upload" zijn daarmee overbodig en worden weer weggehaald (alleen die twee, niets anders).
 */
return new class extends Migration
{
    public function up(): void
    {
        $rol = DB::table('roles')->whereNull('application_id')->where('slug', 'binnendienst')->where('created_at', '>=', '2026-12-21')->value('id');
        if ($rol) {
            DB::table('user_roles')->where('role_id', $rol)->delete();
            DB::table('role_permissions')->where('role_id', $rol)->delete();
            DB::table('roles')->where('id', $rol)->delete();
        }
        $recht = DB::table('permissions')->whereNull('application_id')->where('key', 'smartview.upload')->value('id');
        if ($recht) {
            DB::table('role_permissions')->where('permission_id', $recht)->delete();
            DB::table('permissions')->where('id', $recht)->delete();
        }
    }

    public function down(): void
    {
        // Niet terugzetten: toegang loopt via de Dashboard-app.
    }
};
