---
titel: Beheer – Uploads Smartview: welk rapport waarvoor
rollen: beheer
volgorde: 72
samenvatting: Zo upload je de Smartview-rapporten die het Dashboard en de andere apps voeden, en koppel je Smartview-codes aan medewerkers.
---

## Wat doe je hiermee

De Smartview-rapporten voeden het Industrial-dashboard en de andere apps: wat er in huur staat, de planning,
de factuurrun, de vloot en meer. Je exporteert een rapport in Smartview en uploadt het hier op de juiste kaart.
CORE herkent het rapport aan de kopregel en weigert een verkeerd bestand. Daarna zijn de gegevens direct
zichtbaar in het Dashboard, op de klantkaart, op de artikelpagina en in apps zoals de tankapp en de schade-app.

## Zo kom je erin

1. Klik in de oranje balk op **Beheer**.
2. Kies **Uploads Smartview**.

## Welk rapport waarvoor

| Kaart | Bestand uit Smartview | Hoe vaak | Waarvoor |
|---|---|---|---|
| **Vlootvoorraad (Items With Every Status)** | Items With Every Status | meerdere keren per dag | Status en huidig depot van elke machine in de Industrial-vloot; bezettingsmeters en voorraadcheck |
| **Goederen in, nog af te melden (0.05)** | 0.05 Goods in to be off hired | dagelijks | Retour geboekte machines met klant en contract; tankapp en schade-app vullen hiermee klant/contract/project in |
| **In huur (What's Out Where)** | boels_whatsoutwhere_incllimitedmode | dagelijks | Alles wat in huur staat, met weekhuur en status (ook op te halen); In huur, Ophaallijst, AVI, klantkaart en "Waar staat dit nu?" |
| **Uit factuurrun** | 0.07 Contracts and items not part of invoice run | wekelijks | Contracten die niet in de facturatierun zitten en gecontroleerd moeten worden |
| **Planning + pickstand (8.7)** | 8.7 INDUSTRIAL HOP, SOP and DT View | dagelijks | Orders met leverdatum, gepickt/totaal en verkoper; Planning, Planbord en het blok Vandaag |
| **Contractregels te leveren (3.4)** | 3.4 Contract Items due for delivery today and the future | dagelijks | Per artikelregel de echte leverdatum, ook offertes en bijhuur op lopende contracten |
| **Projectnummers (8.A Schedule Hire logistic)** | 8.A INDUSTRIAL Schedule Hire logistic | dagelijks | Projectnummer per contract; de voorraadcheck zoekt hiermee op project |

Gebruik bij het exporteren de standaardnaam die op de kaart staat.

## Een rapport uploaden

1. Exporteer het rapport in Smartview.
2. Sleep het bestand op de juiste kaart. Het wordt meteen verwerkt.
3. Of klik op de kaart in het bestandsveld, kies het bestand en klik op **Verwerken**.
4. Bovenaan verschijnt een groene melding met het resultaat, of een rode melding als het bestand niet herkend wordt.
5. Op de kaart staat daarna de **Laatste stand**: datum en tijd, wie uploadde en hoeveel regels en contracten
   (bij de vloot: machines en depots).

## Controleren of alles actueel is

1. Een kaart met een gele rand en het woord **verouderd** is langer niet geüpload dan de bedoeling is.
2. Staat er **Nog nooit geüpload.**, dan zijn er nog geen gegevens van dat rapport.
3. Onderaan staat **Laatste uploads** met de laatste 25 uploads: soort, bestand, wie, aantal regels, contracten,
   overgeslagen regels en rapportdatum.

## Smartview-codes koppelen aan medewerkers

Smartview noteert wie iets heeft aangemaakt als een korte code: de eerste vijf letters van de achternaam (zonder
tussenvoegsel) plus de eerste letter van de voornaam. CORE koppelt die automatisch als precies één medewerker past.

1. Klik bovenaan op **Smartview-codes → medewerkers**. Een geel getal geeft aan hoeveel codes nog open staan.
2. Gele regels zijn nog niet gekoppeld. Kies bij **Koppelen** de juiste persoon. Bovenaan staan **Suggesties**.
3. Klik op **Opslaan**.
4. Staat iemand alleen als gebruiker in CORE (zonder medewerkerkaart)? Kies dan die gebruiker; CORE maakt een
   medewerkerkaart aan en koppelt het account. Met de knop **Kaarten aanmaken voor … gebruiker(s) zonder
   medewerkerkaart** doe je dat voor iedereen tegelijk.

## Goed om te weten

- Alleen contracten van het depot waarvoor CORE is ingesteld worden meegenomen. De vlootvoorraad bevat alle Industrial-depots.
- Een nieuw rapport vervangt de vorige stand van hetzelfde soort.
- Upload het juiste bestand op de juiste kaart. Een verkeerd bestand wordt geweigerd, maar controleer altijd de melding.
- Bij de planning (8.7) hoort de platte "View"-export, niet een andere variant.
- Door codes te koppelen komt werk uit Smartview, zoals contracten uit de factuurrun, bij de juiste medewerker terecht.

## Vragen of problemen

Neem contact op met de beheerder van de app of met je leidinggevende.
