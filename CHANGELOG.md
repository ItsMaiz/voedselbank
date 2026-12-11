# Versiegeschiedenis

## v1-dag1 (maandag 7 december 2026)
- Opdracht geanalyseerd, user stories en planning voor 5 dagen gemaakt
- Database ontworpen (ERD) met testdata (eis 16)
- Inloggen, rollen en versleutelde wachtwoorden (eis 13 en 14), AVG-maatregelen (eis 15)
- Management: producten en leveranciers beheren, leveringen invoeren, leveranciers per productgroep, grafiek (eis 1 t/m 4)
- Magazijn: pakketten aanmaken en vullen, weekoverzicht, controle compleet pakket (eis 5 t/m 8)
- Gemeenschappelijk: beschikbaarheid opgeven, rooster, dagplanning, functies beheren
- Gebruikersbeheer en eigen wachtwoord wijzigen
- 34 tests uitgevoerd, allemaal geslaagd
- Portfolio dag 1

## v2-dag2 (dinsdag 8 december 2026)
- Wireframes van 8 schermen van mijn deel (map wireframes)
- Versiebeheer met Git: commit per onderdeel, tag per dag
- Portfolio afgestemd op de taakverdeling: ik doe magazijnmedewerker (eis 5 t/m 8) en eis 13 t/m 16 plus de gemeenschappelijke planning; mijn teamgenoot doet management (eis 1 t/m 4) met een eigen portfolio
- Portfolio dag 1 gecorrigeerd en portfolio dag 2 gemaakt
- Wireframes naar een eigen map verplaatst
- Map documentatie uit de repository gehaald: de documentatie houden we elk zelf bij

## v3-dag3 (woensdag 9 december 2026)
- Wensen-check: waarschuwing (⚠) als een product niet past bij de wensen van de klant; toevoegen alleen na "Toch toevoegen"
- Nieuwe pagina Productkenmerken voor de magazijnmedewerker: per product aanvinken voor welke wensen het niet geschikt is
- Houdbaarheid: bij product kiezen staat per categorie eerst wat het eerst over datum gaat, met melding "bijna over datum"
- Sticker en paklijst afdrukken per pakket (pakketnummer, naam klant, uitgiftedatum, lijst met producten)
- Database: los importbestand 04_dag3_wensen.sql (nieuwe tabel product_niet_geschikt + testdata), ERD bijgewerkt
- Nieuw ontwerp met diepte: zwevende kaarten met schaduw, tegels die licht kantelen, knoppen met een onderrand die indrukken, nieuwe kopbalk met logo en lettertypes
- Startpagina met tegels en iconen, inlogscherm in twee vlakken, bij een pakket in één oogopslag groene en rode categorietegels
- Alleen opmaak: geen wijziging in de database of in de werking
- Wireframes bijgewerkt naar het nieuwe ontwerp (versie 2) en nieuw wireframe 09 Productkenmerken
- Inlogscherm: groene vlak wordt op een telefoon nu echt verborgen

## v4-dag4 (donderdag 10 december 2026)
- Nieuwe pagina Houdbaarheid voor de magazijnmedewerker: elke dag vanzelf bijgewerkte lijst van leveringen die over datum zijn en van leveringen die binnen 7 dagen over datum gaan
- Over datum uit de voorraad halen: de medewerker vult in hoeveel er nog lag; de voorraad gaat omlaag en er wordt bewaard hoeveel, wanneer en door wie
- Seintje met het aantal leveringen over datum in het menu, op de startpagina en bij het vullen van een pakket
- Database: los importbestand `05_dag4_houdbaarheid.sql` (drie nieuwe kolommen in `levering`), ERD bijgewerkt
- Testen: testprotocol met 48 testgevallen (stappen en verwacht resultaat per testgeval) uitgevoerd, allemaal geslaagd
- Bij het testen gevonden en opgelost: op een telefoon schoof de pagina van een pakket opzij; het menu klapt nu eerder in op een smal scherm
- Testrapport met bevindingen en een conclusie per functionaliteit in het portfolio
- Diagrammen: use case diagram en activiteitendiagram (map `diagrammen/`)
- Documentatie bijgewerkt aan de hand van het beoordelingsformulier: onderbouwing van keuzes, kwaliteit van de code, verbetervoorstellen

## v5-dag5 (vrijdag 11 december 2026)
- Baby-check: producten die alleen voor gezinnen met een baby zijn (luiers, babyvoeding) krijgen bij een gezin zonder baby een waarschuwing (⚠) en kunnen alleen met "Toch toevoegen" in het pakket
- Bij een gezin met een baby staat een melding zolang er nog geen babyproduct in het pakket zit
- Productkenmerken: nieuwe kolom "Alleen voor gezin met baby" om babyproducten aan te vinken
- Eis 8 is niet veranderd: uit elke categorie moet nog steeds een product in het pakket
- Database: los importbestand `06_dag5_babyproducten.sql` (kolom `alleen_baby` in `product`), ERD bijgewerkt
- Feedback van de docent verwerkt: bij beschikbaarheid vul je in van hoe laat tot hoe laat je kunt; bij het inplannen kies je een begintijd en een eindtijd
- De tijden staan in de dagplanning, de totale planning en Mijn rooster
- Vaste weekdiensten (vinkje "Elke week"): de planning loopt vanzelf door en wordt elke dag aangevuld tot 4 weken vooruit
- Eén dag weghalen, niet beschikbaar melden of een vaste dienst stoppen kan zonder de rest van de reeks te veranderen
- Database: los importbestand `07_dag5_planning_tijden.sql` (tijden in `beschikbaarheid` en `planning`, nieuwe tabel `planning_vast`, testdata met elke werkdag andere mensen en tijden)
- Snelheid: Bootstrap staat nu lokaal in de website (map `css` en `js`) en de lettertypes laden op de achtergrond, zodat de site ook snel is als internet traag is of ontbreekt; controles op de database worden onthouden per sessie en de planning wordt hooguit één keer per dag aangevuld
- Veiligheid: automatisch uitloggen. Wie het tabblad of de browser sluit, moet daarna opnieuw inloggen; na 30 minuten niets doen word je ook uitgelogd. Het inlogscherm legt uit waarom (`login.php`, `logout.php`, `includes/functies.php`, `includes/header.php`)
- Testen: testprotocol uitgebreid naar 65 testgevallen en helemaal opnieuw uitgevoerd, allemaal geslaagd
- Presentatie van het eindresultaat
- Reflectie en eindversie van het portfolio
