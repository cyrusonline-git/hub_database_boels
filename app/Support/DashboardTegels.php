<?php

namespace App\Support;

/**
 * Startpagina per dashboardrol (Wim 04-12-2026): catalogus van dashboard-onderdelen die als tegel op de CORE-startpagina
 * kunnen staan, en de standaardinstelling per rol. Wat een rol echt krijgt staat in dashboard_rol_instellingen
 * (in te stellen via Beheer → Applicaties → Dashboard → Startpagina per rol).
 */
class DashboardTegels
{
    public const INDELINGEN = [
        'dashboard' => 'Dashboard-indeling (tegels in het midden + blok Vandaag)',
        'gewoon' => 'Gewone indeling (tegels bij Jouw applicaties, zonder Vandaag)',
    ];

    /** sleutel => [label, icoon, pad, omschrijving, breed] */
    public static function catalogus(): array
    {
        return [
            'dashboard' => ['Dashboard', 'bi-speedometer2', '/', 'Mijn start: vandaag te leveren, op te halen, factuurrun', true],
            'planning' => ['Planning', 'bi-calendar-check', '/planning', 'Orders per leverdag met pickstand', false],
            'planbord' => ['Planbord', 'bi-kanban', '/planbord', 'Aankomende orders op tijd', false],
            'factuurrun' => ['Uit factuurrun', 'bi-receipt', '/factuurrun', 'Contracten die niet gefactureerd worden', false],
            'referenties' => ['PO-bewaking', 'bi-receipt-cutoff', '/referenties', 'Contracten zonder klantreferentie of PO-nummer', false],
            'voorraad' => ['Voorraadcheck', 'bi-search', '/voorraad', 'Contract/project: wat hebben we, waar staat de rest, aanvragen', false],
            'planner' => ['Stockplanner', 'bi-calendar3-range', '/voorraad/planner', 'Wanneer komen we materieel tekort? Per subgroep in de tijd', false],
            'vloot' => ['Vlootmeters', 'bi-speedometer', '/vloot', 'Bezetting en status per depot en subgroep', false],
            'vloottrend' => ['Vloottrend', 'bi-graph-up', '/vloot/trend', 'Bezetting van de vloot in de tijd', false],
            'ophalen' => ['Ophaallijst', 'bi-arrow-return-left', '/in-huur/ophalen', 'Afgemeld, nog op te halen', false],
            'inhuur' => ['In huur', 'bi-box-seam', '/in-huur', 'Alles wat bij klanten staat', false],
            'avi' => ['AVI', 'bi-cash-coin', '/in-huur/avi', 'Weekhuur per klant en in de tijd', false],
            'team' => ['Acties per persoon', 'bi-people', '/team', 'Open werk per medewerker', false],
            'overzicht' => ['Managementoverzicht', 'bi-graph-up-arrow', '/overzicht', 'Alle cijfers van Smartview en de apps bij elkaar', false],
            'werkplaatsbord' => ['Werkplaatsbord', 'bi-tv', '/werkplaats', 'Wat de werkplaats moet nakijken; toewijzen en TV-link', false],
            'mijnwerk' => ['Mijn werk', 'bi-wrench-adjustable', '/werkplaats/mijn', 'Wat moet ik nakijken: start en meld af', false],
        ];
    }

    /**
     * Indeling en tegels voor een gebruiker. $rollen = [[id, slug], ...] (dashboardrollen), $instellingen = [role_id => ['indeling', 'tegels']].
     * Meerdere rollen: tegels samen; dashboard-indeling zodra één rol die heeft. Rol zonder instelling → standaard.
     *
     * @return array{indeling: string, tegels: string[]}
     */
    public static function voorRollen(array $rollen, array $instellingen, bool $superAdmin = false): array
    {
        if ($superAdmin) {
            return ['indeling' => 'dashboard', 'tegels' => array_keys(self::catalogus())];
        }
        $indeling = 'gewoon';
        $sleutels = [];
        foreach ($rollen as [$id, $slug]) {
            $inst = $instellingen[$id] ?? self::standaard(str_replace('-', '_', (string) $slug));
            if (($inst['indeling'] ?? 'dashboard') === 'dashboard') {
                $indeling = 'dashboard';
            }
            $sleutels = array_merge($sleutels, (array) ($inst['tegels'] ?? []));
        }

        return ['indeling' => $rollen ? $indeling : 'dashboard',
            'tegels' => array_values(array_filter(array_keys(self::catalogus()), fn ($k) => in_array($k, $sleutels, true)))];
    }

    /** Standaard per rol (slug met underscores) = de startpagina zoals die vóór deze instelling was, plus werkplaats/expeditie. */
    public static function standaard(string $rol): array
    {
        $basis = ['dashboard', 'planning', 'planbord', 'voorraad', 'planner', 'vloot', 'ophalen', 'inhuur'];
        $kantoor = ['factuurrun', 'referenties'];
        $manager = ['avi', 'team', 'overzicht'];

        return match ($rol) {
            'binnendienst' => ['indeling' => 'dashboard', 'tegels' => array_merge($basis, $kantoor, ['avi'])],
            'servicedesk' => ['indeling' => 'dashboard', 'tegels' => array_merge($basis, $kantoor)],
            'area_manager', 'bu_manager', 'admin' => ['indeling' => 'dashboard', 'tegels' => array_merge($basis, $kantoor, $manager)],
            'vlootmanager' => ['indeling' => 'dashboard', 'tegels' => $basis],
            'expeditie' => ['indeling' => 'gewoon', 'tegels' => ['planning', 'ophalen', 'voorraad']],
            'werkplaats' => ['indeling' => 'gewoon', 'tegels' => ['mijnwerk']],
            'werkplaatschef' => ['indeling' => 'gewoon', 'tegels' => ['mijnwerk', 'werkplaatsbord', 'voorraad', 'planner']],   // + voorraad (Wim 09-12-2026)
            default => ['indeling' => 'dashboard', 'tegels' => $basis],
        };
    }
}
