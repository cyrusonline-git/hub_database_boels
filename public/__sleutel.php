<?php
/**
 * Gedeelde sleutelcontrole voor de beheerscripts in public/ (__pull_deploy, __migrate, __log, …) — Wim 07-12-2026.
 *
 * - De sleutel (DEPLOY_SECRET uit de server-.env) komt NIET meer in de URL (die belandt in serverlogs en
 *   browsergeschiedenis), maar in de header  X-Deploy-Key: <sleutel>  of als POST-veld k.
 *       curl -H "X-Deploy-Key: $K" https://databasehub.sorai.nl/__migrate.php
 * - Optioneel: DEPLOY_IPS=1.2.3.4,5.6.7.8 in de server-.env → alleen vanaf die IP-adressen.
 * - Een foute sleutel wacht even (raden wordt traag) en geeft 403.
 *
 * Direct openen van dit bestand doet niets.
 */

if (! function_exists('boels_env_waarde')) {
    function boels_env_waarde(string $sleutel): ?string
    {
        foreach ([__DIR__ . '/../laravel_app/.env', __DIR__ . '/../.env'] as $envFile) {
            if (is_file($envFile) && preg_match('/^' . preg_quote($sleutel, '/') . '=(.*)$/m', (string) file_get_contents($envFile), $m)) {
                return trim(trim($m[1]), "\"'");
            }
        }

        return null;
    }

    /** Stopt met 403 tenzij de juiste sleutel is meegestuurd; geeft de sleutel terug. */
    function boels_controleer_sleutel(): string
    {
        header('Cache-Control: no-store');
        header('X-Robots-Tag: noindex, nofollow');
        $secret = (string) boels_env_waarde('DEPLOY_SECRET');
        $gegeven = (string) ($_SERVER['HTTP_X_DEPLOY_KEY'] ?? ($_POST['k'] ?? ''));
        $ips = array_filter(array_map('trim', explode(',', (string) boels_env_waarde('DEPLOY_IPS'))));
        $ipOk = ! $ips || in_array((string) ($_SERVER['REMOTE_ADDR'] ?? ''), $ips, true);
        if (strlen($secret) < 16 || $gegeven === '' || ! hash_equals($secret, $gegeven) || ! $ipOk) {
            usleep(random_int(400000, 900000));
            http_response_code(403);
            exit('forbidden');
        }

        return $secret;
    }
}
