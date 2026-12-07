-- =============================================================
-- Voedselbank Geldermalsen - gemeenschappelijke functionaliteit:
-- beschikbaarheid medewerkers / medewerkers inplannen
-- =============================================================
USE voedselbank;

-- Functies binnen de voedselbank (nieuwe functies toevoegen of splitsen kan via de website)
CREATE TABLE functie (
    id           INT AUTO_INCREMENT PRIMARY KEY,
    naam         VARCHAR(60)  NOT NULL UNIQUE,
    omschrijving VARCHAR(255),
    actief       TINYINT(1)   NOT NULL DEFAULT 1
);

-- Welke functies een medewerker/vrijwilliger wil uitvoeren
CREATE TABLE gebruiker_functie (
    gebruiker_id INT NOT NULL,
    functie_id   INT NOT NULL,
    PRIMARY KEY (gebruiker_id, functie_id),
    CONSTRAINT fk_gf_gebruiker FOREIGN KEY (gebruiker_id) REFERENCES gebruiker(id) ON DELETE CASCADE,
    CONSTRAINT fk_gf_functie   FOREIGN KEY (functie_id)   REFERENCES functie(id)   ON DELETE CASCADE
);

-- Per dag: is de medewerker beschikbaar of niet
CREATE TABLE beschikbaarheid (
    gebruiker_id INT        NOT NULL,
    datum        DATE       NOT NULL,
    beschikbaar  TINYINT(1) NOT NULL,
    opmerking    VARCHAR(255),
    PRIMARY KEY (gebruiker_id, datum),
    CONSTRAINT fk_besch_gebruiker FOREIGN KEY (gebruiker_id) REFERENCES gebruiker(id) ON DELETE CASCADE
);

-- Dagplanning: wie staat op welke datum op welke functie (max. 1 functie per persoon per dag)
CREATE TABLE planning (
    id             INT AUTO_INCREMENT PRIMARY KEY,
    datum          DATE NOT NULL,
    functie_id     INT  NOT NULL,
    gebruiker_id   INT  NOT NULL,
    ingepland_door INT  NULL,
    ingepland_op   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uk_planning_persoon_dag (datum, gebruiker_id),
    CONSTRAINT fk_plan_functie   FOREIGN KEY (functie_id)     REFERENCES functie(id),
    CONSTRAINT fk_plan_gebruiker FOREIGN KEY (gebruiker_id)   REFERENCES gebruiker(id) ON DELETE CASCADE,
    CONSTRAINT fk_plan_door      FOREIGN KEY (ingepland_door) REFERENCES gebruiker(id) ON DELETE SET NULL
);

-- ---------------- Testdata (eis 16) ----------------
INSERT INTO functie (id, naam, omschrijving) VALUES
(1, 'Magazijnmedewerker', 'Algemeen werk in het magazijn'),
(2, 'Medewerker inname',  'Neemt leveringen in ontvangst en controleert ze'),
(3, 'Pakketsamensteller', 'Stelt op donderdag de voedselpakketten samen'),
(4, 'Uitgifte',           'Geeft op vrijdag de pakketten uit aan klanten'),
(5, 'Chauffeur',          'Haalt producten op bij leveranciers');

-- Extra vrijwilligers (wachtwoord ook Welkom123!)
INSERT INTO gebruiker (id, voornaam, achternaam, email, wachtwoord_hash, rol_id) VALUES
(5, 'Annelies', 'Verbeek', 'annelies@voedselbank.test', '$2y$10$aO19OXfGWydnLtCB316z2.cPP9hE3Cay9C9rfICMZA80X7i/INvF6', 2),
(6, 'Mehmet',   'Kaya',    'mehmet@voedselbank.test',   '$2y$10$aO19OXfGWydnLtCB316z2.cPP9hE3Cay9C9rfICMZA80X7i/INvF6', 3),
(7, 'Ruud',     'Hoekstra','ruud@voedselbank.test',     '$2y$10$aO19OXfGWydnLtCB316z2.cPP9hE3Cay9C9rfICMZA80X7i/INvF6', 3);

INSERT INTO gebruiker_functie (gebruiker_id, functie_id) VALUES
(2,1),(2,3),(3,2),(3,3),(4,4),(5,1),(5,2),(5,3),(6,4),(6,5),(7,4),(7,5);

-- Beschikbaarheid week 50 en 51 van 2026
INSERT INTO beschikbaarheid (gebruiker_id, datum, beschikbaar, opmerking) VALUES
(2,'2026-12-10',1,NULL),(2,'2026-12-11',0,'Tandarts'),(2,'2026-12-17',1,NULL),
(3,'2026-12-08',1,NULL),(3,'2026-12-10',1,NULL),(3,'2026-12-17',1,NULL),
(4,'2026-12-11',1,NULL),(4,'2026-12-18',1,NULL),
(5,'2026-12-08',1,NULL),(5,'2026-12-10',1,NULL),(5,'2026-12-11',1,NULL),(5,'2026-12-17',0,'Op vakantie'),
(6,'2026-12-09',1,NULL),(6,'2026-12-11',1,NULL),(6,'2026-12-18',1,NULL),
(7,'2026-12-09',1,NULL),(7,'2026-12-11',0,NULL),(7,'2026-12-18',1,NULL);

INSERT INTO planning (datum, functie_id, gebruiker_id, ingepland_door) VALUES
('2026-12-08', 2, 3, 1),
('2026-12-08', 2, 5, 1),
('2026-12-09', 5, 6, 1),
('2026-12-10', 3, 2, 1),
('2026-12-10', 3, 5, 1),
('2026-12-11', 4, 4, 1),
('2026-12-11', 4, 6, 1);
