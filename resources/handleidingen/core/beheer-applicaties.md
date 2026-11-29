---
titel: Beheer – Applicaties en app-tegels
rollen: beheer
volgorde: 64
samenvatting: Zo koppel je een nieuwe app aan CORE, pas je de tegel aan, beperk je de toegang en beheer je de rollen van een app.
---

## Wat doe je hiermee

Onder **Applicaties** staan alle apps die aan CORE gekoppeld zijn. Elke app heeft een tegel op het startscherm
met naam, beschrijving, icoon en kleur. Hier koppel je nieuwe apps, pas je de tegels aan, beperk je een app tot
bepaalde area's, depots of landen en beheer je de rollen die in de app bestaan.

## Zo kom je erin

1. Klik in de oranje balk op **Beheer**.
2. Kies **Applicaties**.

## Een nieuwe app koppelen

1. Vul bij **Nieuwe app:** het adres van de app in, bijvoorbeeld https://naam.sorai.nl.
2. Klik op **Koppel via URL**. CORE maakt de tegel aan en haalt de rollen van de app automatisch op.
3. Lukt dat niet (de app is er nog niet op voorbereid), klik dan op **Handmatig toevoegen** en vul de gegevens zelf in.

## Een tegel aanpassen

1. Klik bij de app op het potloodje.
2. Pas aan wat nodig is:
   - **Naam** en **Beschrijving** (de tekst op de tegel);
   - **URL** (waar de tegel naartoe gaat);
   - **Icoon (Bootstrap Icons)**, bijvoorbeeld *bi-truck*;
   - **Kleur**, bijvoorbeeld #FF6600;
   - **Volgorde** (lager getal = eerder in de lijst);
   - **Actief**: uitvinken verbergt de tegel voor iedereen.
3. Klik op **Opslaan**.

## Toegang beperken

1. Vul onder **Toegangsrestricties** in:
   - **Restricted to areas**, bijvoorbeeld "Zuid, Noord";
   - **Restricted to depots**;
   - **Restricted to countries**.
2. Klik op **Opslaan**.
3. Leeg = iedereen met een rol in de app ziet hem. Ingevuld = alleen gebruikers met overlap in hun
   toegangsgebieden zien de tegel.

## Rollen in een app beheren

Open de app (potloodje). Onder het formulier staat het blok **Rollen in deze app**.

1. Je ziet per rol de naam en het aantal gebruikers.
2. **Nieuwe rol**: vul de naam (bijvoorbeeld *Monteur*) en eventueel een omschrijving in en klik op **Rol toevoegen**.
   De nieuwe rol ziet de tegel van deze app automatisch.
3. **Importeer rollen**: haalt de actuele rollenlijst op die de app zelf publiceert.
4. **Neem gebruikers over (eenmalig)**: haalt op wie in de app welke rol heeft en koppelt die aan CORE-logins.
   Let op: medewerkers die nog geen login hebben maar wel in de medewerkerslijst staan, krijgen meteen een activatiemail.
   Hiervoor moet de **Sync-sleutel** van de app ingevuld zijn.
5. Met het potloodje of prullenbakje bewerk of verwijder je een rol. Gebruikers verliezen een verwijderde rol.

Rollen toekennen aan personen doe je bij **Beheer → Gebruikers (login)**.

## Goed om te weten

- Super-admins zien altijd alle actieve apps, ook met toegangsrestricties.
- Een app verwijderen haalt de tegel bij iedereen weg. Wil je hem tijdelijk verbergen, vink dan **Actief** uit.
- Iconen zoek je op de website van Bootstrap Icons; gebruik de naam die met *bi-* begint.
- Een tegel met een adres binnen CORE zelf opent in hetzelfde tabblad; andere apps openen in een nieuw tabblad.
- Vul de **Sync-sleutel** alleen in als de app daarom vraagt. Deel die sleutel niet.

## Vragen of problemen

Neem contact op met de beheerder van de app of met je leidinggevende.
