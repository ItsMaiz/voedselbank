# Database Voedselbank Geldermalsen

## Importeren in phpMyAdmin (XAMPP)

1. Start in het XAMPP Control Panel **Apache** en **MySQL**.
2. Ga naar http://localhost/phpmyadmin.
3. Klik bovenaan op **Importeren** (niet eerst een database kiezen).
4. Kies het bestand `voedselbank.sql` en klik op **Importeren**.
5. Links verschijnt de database `voedselbank` met alle tabellen, views en testdata.

`voedselbank.sql` = `01_schema.sql` + `02_testdata.sql` + `03_planning.sql` + `04_dag3_wensen.sql` in één bestand (voor een nieuwe installatie).

**Al een database?** Importeer dan alleen `04_dag3_wensen.sql`. Dat voegt de tabel `product_niet_geschikt` en testdata toe zonder bestaande gegevens te wissen. Let op: het script verwijdert een bestaande database `voedselbank` en maakt hem opnieuw aan, dus importeer opnieuw om terug te gaan naar de schone testdata.

**Dag 4:** importeer daarna ook `05_dag4_houdbaarheid.sql` (ook bij een nieuwe installatie, na `voedselbank.sql`). Dat voegt drie kolommen toe aan de tabel `levering` voor de pagina Houdbaarheid. Er wordt niets gewist en je mag het bestand vaker importeren.

**Dag 5:** importeer ook `06_dag5_babyproducten.sql`. Dat voegt de kolom `alleen_baby` toe aan de tabel `product` en zet die aan voor de luiers en de babyvoeding. Er wordt niets gewist en je mag het bestand vaker importeren.

**Dag 5, planning:** importeer ook `07_dag5_planning_tijden.sql`. Dat voegt tijden toe aan `beschikbaarheid` en `planning`, maakt de tabel `planning_vast` (vaste weekdiensten) en zet testdata klaar. Er wordt niets gewist en je mag het bestand vaker importeren.

## Testaccounts (wachtwoord: `Welkom123!`)

| E-mail | Rol |
|---|---|
| management@voedselbank.test | management |
| magazijn@voedselbank.test | magazijnmedewerker |
| magazijn2@voedselbank.test | magazijnmedewerker |
| verdeler@voedselbank.test | verdeler |

## Tabellen en eisen

| Eis | Waar in de database |
|---|---|
| 1 Producten en leveranciers beheren | `product`, `leverancier`, `product_leverancier`, `categorie` |
| 2 Leveringen invoeren | `levering` |
| 3 Leveranciers per productgroep | view `v_leverancier_per_categorie` |
| 4 Grafiek leveringen per productgroep (porties) | view `v_porties_per_categorie` (aantal × porties_per_eenheid) |
| 5 Pakket aanmaken | `pakket` |
| 6 Producten aan pakket toevoegen/verwijderen | `pakket_product` |
| 7 Klanten die deze week nog een pakket nodig hebben | query hieronder |
| 8 Pakket compleet (uit elke categorie een product) | view `v_pakket_compleetheid` |
| Gemeenschappelijk: planning | `functie`, `gebruiker_functie`, `beschikbaarheid`, `planning` (`03_planning.sql`) |
| Dag 3: wensen-check | `product_niet_geschikt` (`04_dag3_wensen.sql`) |
| Dag 4: over datum uit de voorraad | `levering.afgeboekt_aantal`, `afgeboekt_op`, `afgeboekt_door` (`05_dag4_houdbaarheid.sql`) |
| Dag 5: baby-check | `product.alleen_baby` (`06_dag5_babyproducten.sql`) |
| Dag 5: planning met tijden die doorloopt | `beschikbaarheid.van/tot`, `planning.begintijd/eindtijd/vast_id`, `planning_vast` (`07_dag5_planning_tijden.sql`) |
| 13 Rollen | `rol`, `gebruiker.rol_id` |
| 14 Versleutelde wachtwoorden | `gebruiker.wachtwoord_hash` (PHP `password_hash`, bcrypt) |
| 15 AVG | geen BSN/ID-nummer opgeslagen, alleen wat nodig is; `uitgeschreven_op` voor bewaartermijn |
| 16 Testdata | `02_testdata.sql` (verzonnen gegevens) |

Query voor eis 7 (week van een gekozen datum):

```sql
SELECT k.* FROM klant k
WHERE k.actief = 1
  AND NOT EXISTS (SELECT 1 FROM pakket p
                  WHERE p.klant_id = k.id
                    AND YEARWEEK(p.samenstel_datum, 3) = YEARWEEK('2026-12-10', 3));
```

## ERD

```mermaid
erDiagram
    rol ||--o{ gebruiker : heeft
    categorie ||--o{ product : bevat
    product ||--o{ product_leverancier : ""
    leverancier ||--o{ product_leverancier : levert
    leverancier ||--o{ levering : doet
    product ||--o{ levering : "wordt geleverd in"
    gebruiker |o--o{ levering : "voert in"
    klant ||--o{ klant_wens : heeft
    wens ||--o{ klant_wens : ""
    klant ||--o{ pakket : ontvangt
    gebruiker |o--o{ pakket : "stelt samen"
    pakket ||--o{ pakket_product : bevat
    product ||--o{ pakket_product : "zit in"
    gebruiker ||--o{ gebruiker_functie : wil
    functie ||--o{ gebruiker_functie : ""
    gebruiker ||--o{ beschikbaarheid : geeft_op
    gebruiker ||--o{ planning : "staat in"
    functie ||--o{ planning : ""
```
