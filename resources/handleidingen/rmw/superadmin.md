---
titel: Superadmin – RMW-portaal beheren
rollen: superadmin
volgorde: 30
samenvatting: Je leert gebruikers beheren, de bestelcatalogus uploaden, mailadressen en CC-ontvangers instellen, het login-logboek lezen en de app leegmaken.
---

## Wat doe je met deze rol

Als superadmin beheer je het hele RMW-portaal. Je maakt accounts aan, uploadt de catalogus waaruit RMW bestelt en stelt in naar welk Boels-adres de mails gaan. Je kunt ook alles wat de binnendienst kan: de WOW uploaden, schademeldingen afhandelen en bestellingen bekijken. Zie daarvoor de handleiding Binnendienst.

## Zo kom je erin

Klik in Boels CORE op de tegel **RMW Scan**. Je wordt automatisch ingelogd. Heb je ook de rol binnendienst? Kies dan bij **Als welke rol wil je werken?** voor **Super Administrator**. Je komt op het **Super Administrator Dashboard**.

Je kunt de tegels in een andere volgorde zetten. Klik op **Tegels herschikken**, sleep de tegels en klik op **Klaar**. Die volgorde wordt alleen voor jou bewaard.

## Gebruiker toevoegen

1. Klik op de tegel **Gebruikers** en dan op **Nieuwe Gebruiker**.
2. Vul **Naam** en **Gebruikersnaam** in. Een gebruikersnaam mag alleen letters, cijfers en . _ - bevatten, zonder spaties.
3. Vul een **E-mailadres** in. Dat is nodig voor de welkomstmail en voor "wachtwoord vergeten".
4. Kies een **Rol**: Super Administrator, Binnendienst Boels, RMW Administrator of RMW Medewerker.
5. Vul een **Wachtwoord** in van minimaal 8 tekens. Of laat het leeg, dan maakt het portaal er zelf een.
6. Klik op **Gebruiker Aanmaken**.

De gebruiker krijgt zijn inloggegevens per e-mail. Heeft het portaal het wachtwoord gemaakt? Dan moet de gebruiker het bij de eerste keer inloggen wijzigen.

## Gebruiker wijzigen of blokkeren

1. Klik bij **Gebruikers** op het potloodje achter de gebruiker.
2. Pas de gegevens of de rol aan. Zet het vinkje **Account actief** uit om iemand te blokkeren. Klik op **Opslaan**.
3. Nieuw wachtwoord nodig? Vul onder **Wachtwoord Instellen / Resetten** het veld **Nieuw wachtwoord** in, of laat het leeg. Klik dan op **Wachtwoord Instellen**. Het nieuwe wachtwoord wordt naar de gebruiker gemaild.

Een gebruiker verwijderen kan niet in het portaal. Zet het account op inactief.

## Bestelcatalogus uploaden

1. Maak een Excel-bestand (.xlsx) of CSV-bestand met de kolommen **Productgroep**, **Artikelgroep**, **Artikelnummer**, **Omschrijving** en **Aansluitvermogen**. De eerste rij is de kopregel.
2. Klik op de tegel **Catalogus uploaden**.
3. Kies het bestand bij **Bestand** en klik op **Uploaden**.
4. Je ziet hoeveel artikelen nieuw zijn en hoeveel zijn bijgewerkt. Regels zonder artikelnummer worden overgeslagen en apart getoond.

Artikelen met hetzelfde artikelnummer worden bijgewerkt, nieuwe worden toegevoegd. RMW ziet de catalogus onder **Materieel bestellen**.

## Mailadres en CC-ontvangers instellen

1. Open de tegel **Instellingen**. Vul bij **Boels E-mailadres voor Retour Notificaties** het adres in en klik op **Opslaan**. Dit adres krijgt de afmeldingen, schademeldingen, verzoeken om over te zetten en bestellingen.
2. Open de tegel **CC-ontvangers**. Zet bij **CC e-mailadressen** één adres per regel en klik op **Opslaan**. Deze adressen krijgen een kopie van alle uitgaande mails. Laat het veld leeg als er geen extra kopieën moeten gaan.

## Login-logboek bekijken

1. Open de tegel **Login-logboek**.
2. Kies bij **Filter** voor **Alles**, **Ingelogd**, **Uitgelogd** of **Mislukt**.
3. Je ziet de laatste 300 gebeurtenissen, met gebruikersnaam, rol en IP-adres.

Vind je veel mislukte pogingen voor één account? Neem dan contact op met de klant.

## App leegmaken

1. Open de tegel **App leegmaken**.
2. Lees wat er wordt verwijderd: alle contracten en artikelen, de scan-geschiedenis en open scansessies, schademeldingen met foto's, bestellingen, WOW-uploadlogs en e-maillogs.
3. Gebruikers, instellingen (CC-adressen en het Boels-mailadres) en de bestelcatalogus blijven bestaan.
4. Zet het vinkje bij **Ik begrijp dat deze actie alle data verwijdert…**, klik op **Database Opschonen** en bevestig.
5. Klik daarna op **Naar WOW Upload** en upload een nieuw WOW-bestand.

## Goed om te weten

- RMW werkt elke dag in dit portaal. Maak de app alleen leeg als je zeker weet dat het nodig is. Dit kan niet ongedaan worden gemaakt.
- Boels-collega's die via CORE inloggen krijgen vanzelf een account met de rol uit CORE. Hun gebruikersnaam is hun e-mailadres en ze hebben geen wachtwoord.
- Zegt het portaal dat er meerdere accounts zijn met hetzelfde e-mailadres? Pas dan het e-mailadres van één van die accounts aan.
- Een RMW Administrator kan zelf alleen RMW-gebruikers aanmaken en wijzigen.
- Via **QR Scanner** en **Schademelding** kun je zelf ook melden. Dan gaat er echt een mail naar Boels.

## Vragen of problemen

Neem contact op met de beheerder van de app of met je leidinggevende.
