@extends('layouts.app')
@section('title', 'Startpagina per rol')

@section('content')
<style>
    .sp-tabel th.tegel { writing-mode: vertical-rl; transform: rotate(180deg); white-space: nowrap; font-size: .78rem; font-weight: 600; padding: .5rem .25rem; vertical-align: bottom; }
    .sp-tabel td.tegel { text-align: center; }
    .sp-tabel td.tegel input { width: 1.15rem; height: 1.15rem; cursor: pointer; }
    .sp-seg { display: inline-flex; background: rgba(120,120,128,.12); border-radius: 9px; padding: 2px; }
    .sp-seg label { margin: 0; }
    .sp-seg input { display: none; }
    .sp-seg span { display: inline-block; padding: .28rem .8rem; border-radius: 7px; font-size: .82rem; font-weight: 500; cursor: pointer; white-space: nowrap; transition: background-color .2s ease, box-shadow .2s ease; }
    .sp-seg input:checked + span { background: #fff; box-shadow: 0 1px 3px rgba(0,0,0,.12), 0 0 0 .5px rgba(0,0,0,.04); font-weight: 600; }
    .sp-rol { font-weight: 600; } .sp-rol small { display: block; color: #8e8e93; font-weight: 400; }
</style>

<div class="d-flex justify-content-between align-items-end flex-wrap gap-2 mb-3">
    <div>
        <h3 class="mb-1">Startpagina per rol</h3>
        <p class="text-muted mb-0" style="max-width:60rem">Kies per dashboardrol wat iemand op de CORE-startpagina ziet.
            <strong>Dashboard-indeling</strong>: de dashboardtegels in het midden met het blok "Vandaag" (planning, factuurrun, AVI) — voor de binnendienst.
            <strong>Gewoon</strong>: de normale startpagina; de aangevinkte tegels staan bij "Jouw applicaties", zonder "Vandaag".
            Heeft iemand meer rollen, dan krijgt hij alle tegels samen en de dashboard-indeling zodra één rol die heeft.</p>
    </div>
    <a href="{{ route('admin.applications.edit', $application) }}" class="btn btn-outline-secondary"><i class="bi bi-arrow-left"></i> Terug naar {{ $application->name }}</a>
</div>

@if (session('status'))
    <div class="alert alert-success py-2">{{ session('status') }}</div>
@endif

<form method="POST" action="{{ route('admin.applications.startpagina.update', $application) }}" class="card">
    @csrf
    <div class="table-responsive">
        <table class="table table-sm align-middle mb-0 sp-tabel">
            <thead class="table-light">
                <tr>
                    <th style="min-width:11rem">Rol</th>
                    <th style="min-width:12rem">Indeling</th>
                    @foreach($catalogus as $k => $t)
                        <th class="tegel" title="{{ $t[3] }}"><i class="bi {{ $t[1] }} me-1"></i>{{ $t[0] }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
            @foreach($rijen as $x)
                <tr>
                    <td class="sp-rol">{{ $x['rol']->name }}<small>{{ $x['rol']->users_count }} gebruiker{{ $x['rol']->users_count === 1 ? '' : 's' }}</small></td>
                    <td>
                        <div class="sp-seg">
                            <label><input type="radio" name="indeling[{{ $x['rol']->id }}]" value="dashboard" @checked($x['indeling'] === 'dashboard')><span>Dashboard</span></label>
                            <label><input type="radio" name="indeling[{{ $x['rol']->id }}]" value="gewoon" @checked($x['indeling'] === 'gewoon')><span>Gewoon</span></label>
                        </div>
                    </td>
                    @foreach($catalogus as $k => $t)
                        <td class="tegel"><input type="checkbox" class="form-check-input" name="tegels[{{ $x['rol']->id }}][]" value="{{ $k }}" @checked(in_array($k, $x['tegels'], true)) aria-label="{{ $t[0] }} voor {{ $x['rol']->name }}"></td>
                    @endforeach
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
    <div class="card-footer bg-white d-flex justify-content-between align-items-center flex-wrap gap-2">
        <span class="small text-muted">Let op: dit bepaalt alleen de startpagina. Wat iemand in de Dashboard-app mag openen, blijft door zijn rol bepaald (werkplaats ziet bijv. alleen Mijn werk en het werkplaatsbord).</span>
        <button class="btn btn-primary"><i class="bi bi-check-lg"></i> Opslaan</button>
    </div>
</form>
@endsection
