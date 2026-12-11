# Website Voedselbank Geldermalsen

Gewone PHP 8 (zonder framework) met MySQL, Bootstrap 5 en Chart.js.

## Installeren met XAMPP

1. Importeer eerst `database/voedselbank.sql` in phpMyAdmin (zie `database/README.md`).
2. Kopieer de map `website` naar `C:\xampp\htdocs\` en hernoem hem naar `voedselbank`.
3. Open http://localhost/voedselbank in de browser.
4. Heb je in XAMPP een wachtwoord op de MySQL-gebruiker gezet? Pas dan `config.php` aan.

## Inloggen (wachtwoord voor alle accounts: `Welkom123!`)

- management@voedselbank.test: producten, leveranciers, leveringen, overzicht en grafiek
- magazijn@voedselbank.test: pakketten en weekoverzicht
- verdeler@voedselbank.test: alleen planning (verdelers vallen verder buiten de opdracht)
- annelies@, mehmet@, ruud@voedselbank.test: extra vrijwilligers voor de planning

Iedereen kan via het menu **Planning** zijn beschikbaarheid opgeven, zijn rooster bekijken en de totale planning zien.

## Welke pagina hoort bij welke eis

| Eis | Pagina |
|---|---|
| 1 Producten en leveranciers beheren | `producten.php`, `product_form.php`, `leveranciers.php`, `leverancier_form.php` |
| 2 Leveringen invoeren | `leveringen.php` (voorraad gaat automatisch omhoog) |
| 3 Leveranciers per productgroep | `leveranciers_per_categorie.php` |
| 4 Grafiek verdeling leveringen (porties) | `grafiek.php` |
| 5 Pakket aanmaken | `pakketten.php` (max. 1 pakket per klant per week) |
| 6 Producten toevoegen/verwijderen | `pakket.php` (voorraad gaat omlaag/omhoog) |
| 7 Klanten die deze week nog een pakket nodig hebben | `weekoverzicht.php` |
| 8 Pakket compleet | `pakket.php`: ontbrekende categorieën in rood; "gereed melden" kan pas als alle 9 categorieën erin zitten |
| Gemeenschappelijk: beschikbaarheid en planning | `beschikbaarheid.php` (beschikbaarheid + functievoorkeur), `mijn_rooster.php`, `planning.php` (totale planning), `dag_planning.php` (management plant in), `functies.php` (functies toevoegen/splitsen) |
| Dag 3: wensen-check | `pakket.php` waarschuwt (⚠) als een product niet past bij de wensen van de klant; alleen toevoegen met "Toch toevoegen". Kenmerken per product in `product_wensen.php` (magazijn) |
| Dag 3: houdbaarheid | `pakket.php`: per categorie eerst de producten met de vroegste THT, "bijna over datum" binnen 7 dagen |
| Dag 3: sticker en paklijst | `pakket_print.php` (knop "Paklijst en sticker afdrukken" op het pakket) |
| Dag 4: over datum | `houdbaarheid.php` (magazijn): elke dag bijgewerkte lijst van leveringen die over datum zijn of binnen 7 dagen over datum gaan; over datum boek je daar uit de voorraad. Eerst `database/05_dag4_houdbaarheid.sql` importeren |
| Dag 5: baby-check | `pakket.php`: babyproducten (luiers, babyvoeding) krijgen een ⚠ bij een gezin zonder baby en kunnen alleen met "Toch toevoegen" in het pakket; bij een gezin met een baby staat een melding als er nog geen babyproduct in zit. Aanvinken per product in `product_wensen.php`. Eerst `database/06_dag5_babyproducten.sql` importeren |
| Dag 5: planning met tijden | `beschikbaarheid.php` (van/tot), `dag_planning.php` (begintijd, eindtijd, vinkje "Elke week"), `planning.php` en `mijn_rooster.php` tonen de tijden. `werk_planning_bij()` in `includes/functies.php` vult de vaste weekdiensten elke dag aan tot 4 weken vooruit. Eerst `database/07_dag5_planning_tijden.sql` importeren |
| 13 Rollen | `includes/auth.php` (`vereis_rol`), menu per rol, anders foutmelding 403. Management maakt gebruikers aan en geeft ze een rol in `gebruikers.php` / `gebruiker_form.php` |
| 14 Wachtwoorden versleuteld | `password_hash` / `password_verify` in `login.php`, `gebruiker_form.php` en `wachtwoord.php` (eigen wachtwoord wijzigen via je naam rechtsboven). Eisen: min. 8 tekens, letter en cijfer |
| 15 AVG | alleen noodzakelijke gegevens, geen BSN; toegang per rol; uitlogknop |
| 16 Testdata | `database/02_testdata.sql` |

## Beveiliging

- Alle queries met prepared statements (tegen SQL-injectie)
- Alle uitvoer via `e()` / `htmlspecialchars` (tegen XSS)
- CSRF-token op elk formulier
- Nieuwe sessie-id na inloggen, sessiecookie HttpOnly en SameSite
- Bij elk verzoek wordt gecontroleerd of het account nog actief is en wat de rol is: een gebruiker die op inactief wordt gezet, wordt direct uitgelogd
