<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Application;
use App\Models\AuditLog;
use App\Models\DashboardRolInstelling;
use App\Models\Role;
use App\Support\DashboardTegels;
use Illuminate\Http\Request;

/** Startpagina per dashboardrol (Wim 04-12-2026): indeling en tegels op de CORE-startpagina per rol instellen. */
class StartpaginaController extends Controller
{
    public function edit(Application $application)
    {
        abort_unless($application->slug === 'dashboard', 404);
        $rollen = Role::where('application_id', $application->id)->whereNull('deleted_at')->withCount('users')->orderBy('name')->get();
        $inst = DashboardRolInstelling::whereIn('role_id', $rollen->pluck('id'))->get()->keyBy('role_id');

        return view('admin.applications.startpagina', [
            'application' => $application,
            'rijen' => $rollen->map(function ($r) use ($inst) {
                $std = DashboardTegels::standaard(str_replace('-', '_', $r->slug));
                $i = $inst[$r->id] ?? null;

                return ['rol' => $r, 'indeling' => $i->indeling ?? $std['indeling'], 'tegels' => (array) ($i ? $i->tegels : $std['tegels'])];
            }),
            'catalogus' => DashboardTegels::catalogus(),
        ]);
    }

    public function update(Request $request, Application $application)
    {
        abort_unless($application->slug === 'dashboard', 404);
        $catalogus = array_keys(DashboardTegels::catalogus());
        $oud = [];
        $nieuw = [];
        foreach (Role::where('application_id', $application->id)->whereNull('deleted_at')->get() as $r) {
            $indeling = $request->input("indeling.{$r->id}") === 'gewoon' ? 'gewoon' : 'dashboard';
            $tegels = array_values(array_intersect($catalogus, (array) $request->input("tegels.{$r->id}", [])));
            $i = DashboardRolInstelling::firstOrNew(['role_id' => $r->id]);
            $oud[$r->slug] = $i->exists ? ['indeling' => $i->indeling, 'tegels' => $i->tegels] : null;
            $i->fill(['indeling' => $indeling, 'tegels' => $tegels])->save();
            $nieuw[$r->slug] = ['indeling' => $indeling, 'tegels' => $tegels];
        }
        AuditLog::create(['user_id' => $request->user()->id, 'auditable_id' => $application->id, 'auditable_type' => Application::class,
            'event' => 'startpagina_per_rol', 'old_values' => $oud, 'new_values' => $nieuw, 'ip_address' => $request->ip(), 'user_agent' => mb_substr((string) $request->userAgent(), 0, 255)]);

        return redirect()->route('admin.applications.startpagina', $application)->with('status', 'Startpagina per rol opgeslagen. Gebruikers zien het bij hun volgende bezoek aan de startpagina.');
    }
}
