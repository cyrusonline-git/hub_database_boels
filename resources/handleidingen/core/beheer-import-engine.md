---
titel: Beheer – Import Engine: Excel-lijsten inlezen
rollen: beheer
volgorde: 70
samenvatting: Zo lees je een Excel- of CSV-bestand met medewerkers, klanten, machines, projecten of afkoopprijzen in CORE in.
---

## Wat doe je hiermee

Met de Import Engine lees je een Excel- of CSV-bestand in CORE in. Je kiest wat voor gegevens het zijn, koppelt
de kolommen uit je bestand aan de velden in CORE en voert de import uit. Daarna zie je per rij of het gelukt is.
CORE onthoudt je koppelingen, zodat een volgende import van hetzelfde soort bestand sneller gaat.

Soorten gegevens: **Klanten**, **Machines**, **Afkoopprijzen (per subgroep)**, **Projecten** en **Medewerkers**.

## Zo kom je erin

1. Klik in de oranje balk op **Beheer** en kies **Import Engine**.
2. Of klik bij **Medewerkers** op **Importeer Excel**.

## Een bestand importeren

1. Klik op **Nieuwe import**.
2. Kies bij **Entiteit** wat je gaat importeren.
3. Kies bij **Bestand (xlsx, xls, csv)** je bestand (maximaal 25 MB).
4. Klik op **Upload & Mapping**.
5. Je ziet de pagina **Mapping** met het aantal gevonden datarijen. Kies per **Kolom in bestand** bij
   **Mappen naar veld** het juiste veld, of **— niet importeren —**. Velden met een * zijn verplicht. In de
   kolom **Voorbeeldwaarde** zie je de eerste waarde uit je bestand.
6. Importeer je **Medewerkers**? Kies dan de **Business unit van dit bestand**. Alle medewerkers in het bestand
   worden aan die business unit gekoppeld.
7. Vink eventueel **Sync-modus aan** aan (zie hieronder).
8. Klik op **Mapping opslaan**. Je komt op de importpagina.
9. Controleer de gegevens en klik op **Voer import uit**. Wil je nog iets aanpassen, klik dan op **Bewerk mapping**.

## Het resultaat bekijken

1. Na de import zie je **Totaal**, **Geïmporteerd** en **Fouten**.
2. Onder **Resultaten per rij** staat per rij **OK** of **FOUT**, met de foutmelding.
3. In de lijst van de Import Engine zie je alle eerdere imports. Klik op **Details** om ze terug te zien.

## Sync-modus

- Met sync-modus aan worden records die **niet** in het bestand staan op inactief gezet.
- Staan ze bij een latere import weer in het bestand, dan worden ze automatisch weer actief.
- Er verdwijnt niets: records worden alleen als inactief gemarkeerd.
- Bij medewerkers werkt sync-modus alleen binnen de gekozen business unit. Medewerkers van andere business
  units en handmatig aangemaakte kaarten blijven ongemoeid.

## Goed om te weten

- Bestaande records worden bijgewerkt op hun unieke nummer: klantnummer, machinenummer, subgroepnummer,
  projectnummer, of bij medewerkers het personeelsnummer (anders het e-mailadres).
- Gebruik sync-modus alleen met een volledige lijst. Importeer je een deel van de medewerkers met sync-modus aan,
  dan worden alle anderen in die business unit inactief.
- Controleer na de import de rijen met **FOUT** en pas het bestand of de mapping aan.
- Smartview-rapporten upload je niet hier, maar bij **Uploads Smartview**.
- De materieellijst (subgroepen en machinenummers) heeft een eigen scherm: **Materieel import**.

## Vragen of problemen

Neem contact op met de beheerder van de app of met je leidinggevende.
