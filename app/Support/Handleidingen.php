<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Str;

/**
 * Handleidingen per app en per rol (Wim 29-11-2026).
 *
 * Bron: resources/handleidingen/<app-slug>/*.md met front matter:
 *   titel, rollen (komma-gescheiden rol-slugs of "alle"), volgorde, samenvatting.
 *   _app.md = de map-intro van de app (titel = appnaam).
 * App "core" kent de rollen "iedereen" en "beheer" (beheerders).
 * Zichtbaarheid: een app alleen als de gebruiker er toegang toe heeft (CORE altijd); beheerders zien alles.
 */
class Handleidingen
{
    private static ?array $alles = null;

    public static function basis(): string
    {
        return resource_path('handleidingen');
    }

    /** Alle apps met hun documenten, gesorteerd. */
    public static function alles(): array
    {
        if (self::$alles !== null) {
            return self::$alles;
        }
        $apps = [];
        foreach (glob(self::basis() . '/*', GLOB_ONLYDIR) ?: [] as $map) {
            $slug = basename($map);
            if (! preg_match('/^[a-z0-9_-]+$/', $slug)) {
                continue;
            }
            $docs = [];
            foreach (glob($map . '/*.md') ?: [] as $bestand) {
                $doc = self::lees($bestand);
                if ($doc) {
                    $docs[$doc['slug']] = $doc;
                }
            }
            if (! $docs) {
                continue;
            }
            uasort($docs, fn ($a, $b) => [$a['volgorde'], $a['titel']] <=> [$b['volgorde'], $b['titel']]);
            $intro = $docs['_app'] ?? null;
            $apps[$slug] = [
                'slug' => $slug,
                // Mapnaam = appnaam: "Boels Inhuur – over de app" → "Boels Inhuur"
                'titel' => isset($intro['titel']) ? (trim(preg_replace('/\s+[–-]\s+.*$/u', '', $intro['titel'])) ?: $intro['titel']) : Str::headline($slug),
                'samenvatting' => $intro['samenvatting'] ?? '',
                'docs' => $docs,
            ];
        }
        // CORE eerst, daarna op naam
        uasort($apps, fn ($a, $b) => [$a['slug'] !== 'core', mb_strtolower($a['titel'])] <=> [$b['slug'] !== 'core', mb_strtolower($b['titel'])]);

        return self::$alles = $apps;
    }

    /** Eén markdownbestand met front matter inlezen. */
    public static function lees(string $bestand): ?array
    {
        $tekst = @file_get_contents($bestand);
        if ($tekst === false) {
            return null;
        }
        $tekst = str_replace("\r\n", "\n", $tekst);
        $meta = [];
        if (preg_match('/^---\n(.*?)\n---\n?(.*)$/s', $tekst, $m)) {
            foreach (explode("\n", $m[1]) as $regel) {
                if (preg_match('/^([a-z_]+)\s*:\s*(.*)$/i', trim($regel), $kv)) {
                    $meta[strtolower($kv[1])] = trim($kv[2], " \t\"'");
                }
            }
            $tekst = $m[2];
        }
        $slug = basename($bestand, '.md');
        $rollen = array_values(array_filter(array_map(fn ($r) => self::norm($r), explode(',', $meta['rollen'] ?? 'alle'))));

        return [
            'slug' => $slug,
            'titel' => $meta['titel'] ?? Str::headline($slug),
            'rollen' => $rollen ?: ['alle'],
            'volgorde' => (int) ($meta['volgorde'] ?? 50),
            'samenvatting' => $meta['samenvatting'] ?? '',
            'body' => trim($tekst),
        ];
    }

    /** Rol-slugs gelijk maken: area_manager = area-manager. */
    public static function norm(string $rol): string
    {
        return str_replace('_', '-', strtolower(trim($rol)));
    }

    public static function isBeheerder(User $user): bool
    {
        return (bool) $user->is_super_admin || $user->hasRole(['super-admin', 'administrator']);
    }

    /**
     * Wat mag deze gebruiker zien? Per app: zichtbaar ja/nee en zijn rollen in die app.
     * Geeft [appSlug => ['rollen' => [...], 'alles' => bool]] — 'alles' = geen specifieke rol bekend → alle documenten.
     */
    public static function context(User $user): array
    {
        $beheer = self::isBeheerder($user);
        $toegang = $user->applications()->pluck('slug')->map(fn ($s) => strtolower($s))->all();
        $rollenPerApp = [];
        foreach ($user->roles()->with('application')->get() as $rol) {
            $app = $rol->application?->slug;
            if ($app) {
                $rollenPerApp[strtolower($app)][] = self::norm($rol->slug);
            }
        }
        $ctx = [];
        foreach (array_keys(self::alles()) as $slug) {
            if ($slug === 'core') {
                $ctx[$slug] = ['rollen' => $beheer ? ['iedereen', 'beheer'] : ['iedereen'], 'alles' => false];
                continue;
            }
            if (! $beheer && ! in_array($slug, $toegang, true)) {
                continue;
            }
            $rollen = array_values(array_unique($rollenPerApp[$slug] ?? []));
            $ctx[$slug] = ['rollen' => $rollen, 'alles' => $rollen === []];
        }

        return $ctx;
    }

    /** Hoort dit document bij de rollen van de gebruiker? */
    public static function isVanMij(array $doc, array $appCtx): bool
    {
        if (in_array('alle', $doc['rollen'], true) || $appCtx['alles']) {
            return true;
        }

        return (bool) array_intersect($doc['rollen'], $appCtx['rollen']);
    }

    /** Mag de gebruiker dit document openen (ook in "alle rollen")? Beheer-documenten van CORE alleen voor beheerders. */
    public static function magOpenen(string $app, array $doc, array $ctx): bool
    {
        if (! isset($ctx[$app])) {
            return false;
        }
        if ($app === 'core' && in_array('beheer', $doc['rollen'], true) && ! in_array('beheer', $ctx['core']['rollen'], true)) {
            return false;
        }

        return true;
    }

    /** Veilige HTML van een document (geen ruwe HTML uit de markdown). */
    public static function html(array $doc): string
    {
        return Str::markdown($doc['body'], ['html_input' => 'strip', 'allow_unsafe_links' => false]);
    }

    /** Leesbare rolnaam bij een slug. */
    public static function rolLabel(string $rol): string
    {
        $vast = ['alle' => 'Alle rollen', 'iedereen' => 'Iedereen', 'beheer' => 'Beheer', 'bu-manager' => 'BU-manager', 'area-manager' => 'Area-manager', 'superadmin' => 'Superadmin', 'uitvoerder' => 'Monteur'];

        return $vast[$rol] ?? Str::ucfirst(str_replace('-', ' ', $rol));
    }
}
