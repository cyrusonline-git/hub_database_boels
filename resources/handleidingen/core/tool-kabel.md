---
titel: Kabelcalculator – welke verlengkabel?
rollen: iedereen
volgorde: 42
samenvatting: Zo bepaal je welke verlengkabels uit de materieellijst je nodig hebt, met gecontroleerde spanningsval.
---

## Wat doe je hiermee

De kabelcalculator (**Welke kabel?**) kiest verlengkabels uit de materieellijst voor een machine op een
bepaalde afstand van de stroombron. De tool controleert of de spanningsval binnen de grens blijft, stelt de
benodigde stukken samen (bijvoorbeeld 2× 25 m) en geeft alternatieven als het niet past. Bij meer dan 125 A
adviseert de tool losse aders (powerlock), eventueel met aansluitstaarten of een aansluitkast.

## Zo kom je erin

1. Log in op CORE.
2. Klik op het startscherm onder **Handige links** (categorie *Rekentools*) op **Kabelcalculator**.
3. Met **← Terug naar dashboard** ga je terug naar CORE.

## Een kabeladvies berekenen

1. **Spanning**: kies **230 V** (1-fase) of **400 V** (3-fase).
2. **Wat sluit je aan?** Kies hoe je de stroom opgeeft:
   - **Stekker op de machine**: kies 16 A, 32 A, 63 A, 125 A of **>125 A losse aders**. Bij 230 V kun je
     alleen 16 A kiezen.
   - **Ampère**: vul de **Stroom (A per fase)** in. Die staat op het typeplaatje van de machine.
   - **kW**: vul het **Vermogen (kW)** in. Heb je kVA? Vul dan kVA × 0,8 in als kW.
3. Koos je **>125 A losse aders**? Vul dan de stroom in en kies de **Aansluiting op de generator**
   (**Powerlock** of **Klemmenbord (M12)**) en de **Aansluiting bij de machine / verdeler** (**Powerlock**,
   **Klemmenbord (M12)** of **CEE-stekkers**).
4. **Afstand**: vul **Van stroombron tot machine (m)** in. Meet ruim: het gaat om de loopafstand van de kabel.
5. Vink aan wat van toepassing is:
   - **Machine staat in een EX / ATEX-zone**: de tool kiest dan alleen EX-kabels.
   - **Machine heeft een gewone stekker (randaarde) in plaats van CEE** (alleen bij 230 V).
6. Open eventueel **Geavanceerd** om de **Max. spanningsval** (3 %, 5 % standaard, of 8 % als dat met de klant
   is afgestemd) en de **cos φ** aan te passen.
7. Het advies verschijnt meteen rechts.

## Het advies lezen

1. Bovenaan staat het advies, bijvoorbeeld "5x6 mm² · CEE 32 A", met een korte uitleg.
   - **Advies** (groen): de spanningsval blijft binnen de grens.
   - **Advies met kanttekening**: de kabel is te lang voor de grens. De tool noemt de maximale afstand en toont alternatieven.
   - **Niet in de lijst** of **Let op**: er is geen passende kabel. Bijvoorbeeld: meer dan 16 A op 230 V hebben we niet.
2. Onder **Materieel** staan de regels met aantal, groepsnummer en omschrijving.
3. Daaronder zie je de **Stroom per fase**, de **Spanningsval** met een balkje tegen de grens, en de
   **Max. afstand met deze kabel**.
4. Bij te veel spanningsval kan de tool een **Alternatief: dikkere kabel via verdeelkast** of **Wat kan wel** tonen.
5. Onder **Ook beschikbaar in deze klasse** staan varianten (bijvoorbeeld IP67 of 4-polig).
6. Klik op **Kopieer regels** om de materieelregels te kopiëren. Plak ze daarna in je order of mail.

## Goed om te weten

- Bij stekker-invoer rekent de tool met de volle stekkerstroom. Vul de echte stroom in (keuze **Ampère**) voor
  een scherper advies.
- De spanningsval wordt berekend over de werkelijk geleverde lengte: de stukken samen zijn vaak iets langer dan je afstand.
- Moeten er veel losse stukken gekoppeld worden, dan meldt de tool dat dit onpraktisch is. Zet dan liever de
  generator dichterbij of overleg met de specialist.
- In een EX-zone is opschalen via een verdeelkast niet mogelijk zonder EX-materieel.
- De tool bewaart niets.

## Vragen of problemen

Neem contact op met de beheerder van de app of met je leidinggevende.
