<?php

namespace App\Services\Stem;

use Anthropic\Client;
use Anthropic\Messages\ToolUseBlock;
use App\Models\CoreInstelling;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

/**
 * Nova fase 2: vragen die Nova zelf niet herkent gaan naar Claude (Haiku 5.5, goedkoop en snel).
 * Claude weet niets van de data uit zichzelf: hij krijgt tools die ALLEEN LEZEN in CORE (vloot, contracten,
 * klanten, ophaallijst, kerncijfers, collega's) en de opdracht om uitsluitend op die gegevens te antwoorden.
 * Het antwoord is kort en gesproken; Nova spreekt het uit met haar eigen ElevenLabs-stem.
 */
class NovaClaude
{
    public const MODEL = 'claude-haiku-5-5';

    public const MAX_PER_DAG = 300;   // vangnet tegen onverwachte kosten (alle gebruikers samen)

    public function beschikbaar(): bool
    {
        return (bool) CoreInstelling::geheim('anthropic_sleutel') && CoreInstelling::waarde('nova_claude', '1') === '1';
    }

    /**
     * @param  array<int, array{rol:string, tekst:string}>  $geschiedenis  laatste beurten van dit gesprek
     */
    public function vraag(User $user, string $vraag, array $geschiedenis = [], string $taal = 'nl'): string
    {
        $teller = 'nova_claude_dag:'.now()->toDateString();
        if ((int) Cache::get($teller, 0) >= self::MAX_PER_DAG) {
            return $taal === 'en' ? 'I have reached my daily limit for difficult questions.' : 'Ik heb mijn daglimiet voor lastige vragen bereikt.';
        }
        Cache::increment($teller);
        Cache::put($teller, (int) Cache::get($teller, 1), now()->endOfDay());

        $client = new Client(apiKey: CoreInstelling::geheim('anthropic_sleutel'), requestOptions: ['timeout' => 25, 'maxRetries' => 1]);
        $naam = CoreInstelling::waarde('nova_naam', 'Nova');
        $system = "Je bent {$naam}, de spraakassistent van Boels Industrial (verhuur van materieel aan industrie). Je praat met {$user->name}.\n"
            .'Antwoord ALLEEN op basis van de gegevens die je met de tools ophaalt. Weet je het niet of geven de tools het niet, zeg dat eerlijk; verzin niets. '
            .'Gebruik altijd eerst een tool als de vraag over voorraad, vloot, contracten, klanten, offertes, ophalen, planning, cijfers, de andere apps (tankapp, inhuur, schades) of collega\'s gaat. '
            .'Gaat de vraag over een bepaalde app (offertes, inhuur, schades, tankapp, scanner, transportplanner, servicedesk, keuringen, spoedverhuur, voorraad, Shell), gebruik dan app_tabellen en daarna app_query op die app. '
            .'Je antwoord wordt hardop voorgelezen: maximaal 3 korte zinnen, gewone spreektaal, geen opsommingstekens, geen tabellen, geen markdown, geen emoji. '
            .'Noem hooguit de 3 belangrijkste getallen. Vestiging zonder vermelding = depot Rotterdam-Europoort (759). '
            .($taal === 'en' ? 'Answer in English.' : 'Antwoord in het Nederlands.')
            .' Datum vandaag: '.now()->locale('nl')->translatedFormat('l j F Y').'.';

        $messages = [];
        foreach (array_slice($geschiedenis, -6) as $b) {
            if (! empty($b['tekst']) && in_array($b['rol'] ?? '', ['user', 'assistant'], true)) {
                $messages[] = ['role' => $b['rol'], 'content' => mb_substr((string) $b['tekst'], 0, 600)];
            }
        }
        // De API wil afwisselend user/assistant, beginnend met user
        while ($messages && $messages[0]['role'] !== 'user') {
            array_shift($messages);
        }
        if ($messages && end($messages)['role'] === 'user') {
            array_pop($messages);
        }
        $messages[] = ['role' => 'user', 'content' => mb_substr($vraag, 0, 500)];

        try {
            $tools = NovaTools::definities();
            $response = $client->messages->create(model: self::MODEL, maxTokens: 1024, system: $system, tools: $tools, messages: $messages, outputConfig: ['effort' => 'low']);
            $rondes = 0;
            while ($response->stopReason === 'tool_use' && $rondes++ < 6) {
                $resultaten = [];
                foreach ($response->content as $block) {
                    if ($block instanceof ToolUseBlock) {
                        $resultaten[] = ['type' => 'tool_result', 'toolUseID' => $block->id,
                            'content' => json_encode(NovaTools::voerUit($block->name, (array) $block->input, $user), JSON_UNESCAPED_UNICODE)];
                    }
                }
                $messages[] = ['role' => 'assistant', 'content' => $response->content];
                $messages[] = ['role' => 'user', 'content' => $resultaten];
                $response = $client->messages->create(model: self::MODEL, maxTokens: 1024, system: $system, tools: $tools, messages: $messages, outputConfig: ['effort' => 'low']);
            }
            if ($response->stopReason === 'refusal') {
                return $taal === 'en' ? "I can't help with that." : 'Daar kan ik je niet mee helpen.';
            }
            $tekst = '';
            foreach ($response->content as $block) {
                if ($block->type === 'text') {
                    $tekst .= $block->text;
                }
            }

            return trim(preg_replace('/[*#_`]+/', '', $tekst)) ?: ($taal === 'en' ? "I don't know." : 'Dat weet ik niet.');
        } catch (\Throwable $e) {
            Log::warning('Nova/Claude mislukt: '.$e->getMessage());

            return $taal === 'en' ? 'I cannot reach my brain right now. Please try again later.' : 'Ik kan mijn brein nu niet bereiken. Probeer het later nog eens.';
        }
    }
}
