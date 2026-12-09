-- =============================================================
-- Voedselbank Geldermalsen - databaseschema
-- Dekt eisen 1 t/m 8 en 13 t/m 16 (Bijlage 2)
-- Uitvoeren in MySQL/MariaDB (bijv. phpMyAdmin in XAMPP)
-- =============================================================

DROP DATABASE IF EXISTS voedselbank;
CREATE DATABASE voedselbank CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE voedselbank;

-- -------------------------------------------------------------
-- Rollen en gebruikers (eis 13 en 14)
-- -------------------------------------------------------------
CREATE TABLE rol (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    naam        VARCHAR(50)  NOT NULL UNIQUE,   -- management, magazijnmedewerker, verdeler
    omschrijving VARCHAR(255)
);

CREATE TABLE gebruiker (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    voornaam        VARCHAR(50)  NOT NULL,
    achternaam      VARCHAR(80)  NOT NULL,
    email           VARCHAR(120) NOT NULL UNIQUE,  -- dient als gebruikersnaam
    wachtwoord_hash VARCHAR(255) NOT NULL,         -- password_hash() in PHP, nooit leesbaar (eis 14)
    rol_id          INT          NOT NULL,
    actief          TINYINT(1)   NOT NULL DEFAULT 1,
    laatst_ingelogd DATETIME     NULL,
    aangemaakt_op   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_gebruiker_rol FOREIGN KEY (rol_id) REFERENCES rol(id)
);

-- -------------------------------------------------------------
-- Producten, categorieen en leveranciers (eis 1)
-- -------------------------------------------------------------
CREATE TABLE categorie (
    id           INT AUTO_INCREMENT PRIMARY KEY,
    naam         VARCHAR(80)  NOT NULL UNIQUE,
    omschrijving VARCHAR(255)
);

CREATE TABLE leverancier (
    id             INT AUTO_INCREMENT PRIMARY KEY,
    bedrijfsnaam   VARCHAR(100) NOT NULL,
    soort          ENUM('supermarkt','groothandel','boer','bedrijf','instelling','overheid','particulier') NOT NULL,
    straat         VARCHAR(100),
    huisnummer     VARCHAR(10),
    postcode       VARCHAR(7),
    plaats         VARCHAR(60),
    contactpersoon VARCHAR(100),
    email          VARCHAR(120),
    telefoon       VARCHAR(20),
    actief         TINYINT(1) NOT NULL DEFAULT 1,
    aangemaakt_op  DATETIME   NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE product (
    id                 INT AUTO_INCREMENT PRIMARY KEY,
    naam               VARCHAR(100) NOT NULL,
    ean                VARCHAR(13)  UNIQUE,
    categorie_id       INT          NOT NULL,
    eenheid            VARCHAR(30)  NOT NULL DEFAULT 'stuk',   -- bijv. pak, blik, kg
    porties_per_eenheid DECIMAL(5,2) NOT NULL DEFAULT 1,       -- porties voor 1 volwassene
    voorraad           INT          NOT NULL DEFAULT 0,
    actief             TINYINT(1)   NOT NULL DEFAULT 1,
    CONSTRAINT fk_product_categorie FOREIGN KEY (categorie_id) REFERENCES categorie(id),
    CONSTRAINT chk_voorraad CHECK (voorraad >= 0),
    CONSTRAINT chk_porties  CHECK (porties_per_eenheid > 0)
);

-- Een product kan door meerdere leveranciers geleverd worden
CREATE TABLE product_leverancier (
    product_id     INT NOT NULL,
    leverancier_id INT NOT NULL,
    PRIMARY KEY (product_id, leverancier_id),
    CONSTRAINT fk_pl_product     FOREIGN KEY (product_id)     REFERENCES product(id)     ON DELETE CASCADE,
    CONSTRAINT fk_pl_leverancier FOREIGN KEY (leverancier_id) REFERENCES leverancier(id) ON DELETE CASCADE
);

-- -------------------------------------------------------------
-- Leveringen (eis 2, gebruikt voor eis 3 en 4)
-- -------------------------------------------------------------
CREATE TABLE levering (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    leverancier_id  INT      NOT NULL,
    product_id      INT      NOT NULL,
    aantal          INT      NOT NULL,
    leverdatum      DATE     NOT NULL,
    houdbaar_tot    DATE     NULL,
    ingevoerd_door  INT      NULL,
    ingevoerd_op    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_levering_leverancier FOREIGN KEY (leverancier_id) REFERENCES leverancier(id),
    CONSTRAINT fk_levering_product     FOREIGN KEY (product_id)     REFERENCES product(id),
    CONSTRAINT fk_levering_gebruiker   FOREIGN KEY (ingevoerd_door) REFERENCES gebruiker(id) ON DELETE SET NULL,
    CONSTRAINT chk_levering_aantal CHECK (aantal > 0)
);

-- -------------------------------------------------------------
-- Klanten, gezinssamenstelling en wensen
-- AVG (eis 15): alleen gegevens die nodig zijn; geen BSN of ID-nummer
-- -------------------------------------------------------------
CREATE TABLE klant (
    id                 INT AUTO_INCREMENT PRIMARY KEY,
    gezinsnaam         VARCHAR(100) NOT NULL,
    straat             VARCHAR(100),
    huisnummer         VARCHAR(10),
    postcode           VARCHAR(7)   NOT NULL,
    plaats             VARCHAR(60),
    telefoon           VARCHAR(20),
    email              VARCHAR(120),
    aantal_volwassenen TINYINT      NOT NULL DEFAULT 1,  -- > 18 jaar
    aantal_kinderen    TINYINT      NOT NULL DEFAULT 0,  -- > 2 jaar
    aantal_babys       TINYINT      NOT NULL DEFAULT 0,  -- < 2 jaar
    actief             TINYINT(1)   NOT NULL DEFAULT 1,
    ingeschreven_op    DATE         NOT NULL,
    uitgeschreven_op   DATE         NULL,                -- bewaartermijn AVG start hier
    CONSTRAINT chk_volwassenen CHECK (aantal_volwassenen >= 1)
);

CREATE TABLE wens (
    id   INT AUTO_INCREMENT PRIMARY KEY,
    naam VARCHAR(60) NOT NULL UNIQUE   -- geen varkensvlees, veganistisch, allergie gluten, ...
);

CREATE TABLE klant_wens (
    klant_id    INT NOT NULL,
    wens_id     INT NOT NULL,
    toelichting VARCHAR(255),          -- bijv. handmatig ingevulde allergie
    PRIMARY KEY (klant_id, wens_id),
    CONSTRAINT fk_kw_klant FOREIGN KEY (klant_id) REFERENCES klant(id) ON DELETE CASCADE,
    CONSTRAINT fk_kw_wens  FOREIGN KEY (wens_id)  REFERENCES wens(id)
);

-- -------------------------------------------------------------
-- Voedselpakketten (eis 5 t/m 8)
-- -------------------------------------------------------------
CREATE TABLE pakket (
    id                 INT AUTO_INCREMENT PRIMARY KEY,
    pakketnummer       VARCHAR(20) NOT NULL UNIQUE,    -- komt op de sticker
    klant_id           INT         NOT NULL,
    samenstel_datum    DATE        NOT NULL,           -- donderdag
    uitgifte_datum     DATE        NULL,               -- gevuld zodra klant het ophaalt
    status             ENUM('in_samenstelling','gereed','uitgegeven') NOT NULL DEFAULT 'in_samenstelling',
    samengesteld_door  INT         NULL,
    CONSTRAINT fk_pakket_klant     FOREIGN KEY (klant_id)          REFERENCES klant(id),
    CONSTRAINT fk_pakket_gebruiker FOREIGN KEY (samengesteld_door) REFERENCES gebruiker(id) ON DELETE SET NULL
);

CREATE TABLE pakket_product (
    pakket_id  INT NOT NULL,
    product_id INT NOT NULL,
    aantal     INT NOT NULL DEFAULT 1,
    PRIMARY KEY (pakket_id, product_id),
    CONSTRAINT fk_pp_pakket  FOREIGN KEY (pakket_id)  REFERENCES pakket(id) ON DELETE CASCADE,
    CONSTRAINT fk_pp_product FOREIGN KEY (product_id) REFERENCES product(id),
    CONSTRAINT chk_pp_aantal CHECK (aantal > 0)
);

-- -------------------------------------------------------------
-- Views voor rapportages
-- -------------------------------------------------------------

-- Eis 3: leveranciers per productgroep
CREATE VIEW v_leverancier_per_categorie AS
SELECT DISTINCT c.id AS categorie_id, c.naam AS categorie,
       l.id AS leverancier_id, l.bedrijfsnaam, l.plaats, l.contactpersoon, l.telefoon
FROM categorie c
JOIN product p              ON p.categorie_id = c.id
JOIN product_leverancier pl ON pl.product_id = p.id
JOIN leverancier l          ON l.id = pl.leverancier_id;

-- Eis 4: verdeling leveringen per productgroep, op basis van porties
CREATE VIEW v_porties_per_categorie AS
SELECT c.id AS categorie_id, c.naam AS categorie,
       COALESCE(SUM(lv.aantal * p.porties_per_eenheid), 0) AS totaal_porties
FROM categorie c
LEFT JOIN product p   ON p.categorie_id = c.id
LEFT JOIN levering lv ON lv.product_id = p.id
GROUP BY c.id, c.naam;

-- Eis 8: is een pakket compleet? (uit iedere categorie minstens 1 product)
CREATE VIEW v_pakket_compleetheid AS
SELECT pk.id AS pakket_id, pk.pakketnummer,
       COUNT(DISTINCT p.categorie_id)        AS aantal_categorieen_aanwezig,
       (SELECT COUNT(*) FROM categorie)      AS aantal_categorieen_totaal,
       COUNT(DISTINCT p.categorie_id) = (SELECT COUNT(*) FROM categorie) AS is_compleet
FROM pakket pk
LEFT JOIN pakket_product pp ON pp.pakket_id = pk.id
LEFT JOIN product p         ON p.id = pp.product_id
GROUP BY pk.id, pk.pakketnummer;
-- =============================================================
-- Voedselbank Geldermalsen - testdata (eis 16)
-- Alle namen en adressen zijn verzonnen.
-- Wachtwoord van alle testgebruikers: Welkom123!
-- =============================================================
USE voedselbank;

INSERT INTO rol (id, naam, omschrijving) VALUES
(1, 'management',         'Beheert producten, leveranciers en leveringen; bekijkt rapportages'),
(2, 'magazijnmedewerker', 'Stelt voedselpakketten samen'),
(3, 'verdeler',           'Beheert klanten en deelt pakketten uit');

-- Hash = password_hash('Welkom123!', PASSWORD_DEFAULT)
INSERT INTO gebruiker (voornaam, achternaam, email, wachtwoord_hash, rol_id) VALUES
('Marieke', 'de Vries',   'management@voedselbank.test', '$2y$10$aO19OXfGWydnLtCB316z2.cPP9hE3Cay9C9rfICMZA80X7i/INvF6', 1),
('Joost',   'Bakker',     'magazijn@voedselbank.test',   '$2y$10$aO19OXfGWydnLtCB316z2.cPP9hE3Cay9C9rfICMZA80X7i/INvF6', 2),
('Fatima',  'El Amrani',  'magazijn2@voedselbank.test',  '$2y$10$aO19OXfGWydnLtCB316z2.cPP9hE3Cay9C9rfICMZA80X7i/INvF6', 2),
('Kees',    'van Dijk',   'verdeler@voedselbank.test',   '$2y$10$aO19OXfGWydnLtCB316z2.cPP9hE3Cay9C9rfICMZA80X7i/INvF6', 3);

INSERT INTO categorie (id, naam) VALUES
(1, 'Aardappelen, groente, fruit'),
(2, 'Kaas, vleeswaren'),
(3, 'Zuivel, plantaardig en eieren'),
(4, 'Bakkerij en banket'),
(5, 'Frisdrank, sappen, koffie en thee'),
(6, 'Pasta, rijst en wereldkeuken'),
(7, 'Soepen, sauzen, kruiden en olie'),
(8, 'Snoep, koek, chips en chocolade'),
(9, 'Baby, verzorging en hygiëne');

INSERT INTO leverancier (id, bedrijfsnaam, soort, straat, huisnummer, postcode, plaats, contactpersoon, email, telefoon) VALUES
(1, 'Supermarkt De Linge',      'supermarkt',  'Rijksstraatweg', '12',  '4191 AB', 'Geldermalsen', 'Peter Jansen',   'p.jansen@delinge.test',      '0345-100001'),
(2, 'Groothandel Betuwe BV',    'groothandel', 'Industrieweg',   '45',  '4191 KL', 'Geldermalsen', 'Sanne Willems',  'inkoop@betuwegh.test',       '0345-100002'),
(3, 'Fruitteelt Van Leeuwen',   'boer',        'Dorpsstraat',    '88',  '4194 RD', 'Meteren',      'Henk van Leeuwen','info@vanleeuwenfruit.test', '0345-100003'),
(4, 'Bakkerij Het Korenschoof', 'bedrijf',     'Kerkstraat',     '3',   '4191 AC', 'Geldermalsen', 'Ellen Mulder',   'ellen@korenschoof.test',     '0345-100004'),
(5, 'Zuivelboerderij De Waard', 'boer',        'Waardsestraat',  '7',   '4197 HP', 'Tricht',       'Gert de Waard',  'gert@dewaard.test',          '0345-100005'),
(6, 'Drogisterij Gezond',       'supermarkt',  'Markt',          '21',  '4191 BD', 'Geldermalsen', 'Linda Smit',     'l.smit@gezond.test',         '0345-100006'),
(7, 'Gemeente West Betuwe',     'overheid',    'Postbus',        '1',   '4190 AA', 'Geldermalsen', 'Afd. Sociaal',   'sociaal@westbetuwe.test',    '0345-100007'),
(8, 'Kerkgemeenschap Oost',     'instelling',  'Molenweg',       '15',  '4191 MN', 'Geldermalsen', 'Ds. Brouwer',    'diaconie@kerkoost.test',     '0345-100008');

INSERT INTO product (id, naam, ean, categorie_id, eenheid, porties_per_eenheid, voorraad) VALUES
-- 1 Aardappelen, groente, fruit
(1,  'Aardappelen 2,5 kg',        '8710000000011', 1, 'zak',   10,  40),
(2,  'Appels 1 kg',               '8710000000028', 1, 'zak',    6,  55),
(3,  'Wortelen 1 kg',             '8710000000035', 1, 'zak',    5,  30),
(4,  'Sperziebonen in blik',      '8710000000042', 1, 'blik',   3,  60),
-- 2 Kaas, vleeswaren
(5,  'Jonge kaas plakken',        '8710000000059', 2, 'pak',    5,  25),
(6,  'Kipfilet vleeswaren',       '8710000000066', 2, 'pak',    4,  20),
(7,  'Smeerkaas',                 '8710000000073', 2, 'kuipje', 6,  15),
-- 3 Zuivel, plantaardig en eieren
(8,  'Halfvolle melk 1 L',        '8710000000080', 3, 'pak',    4,  70),
(9,  'Eieren 10 stuks',           '8710000000097', 3, 'doos',  10,  35),
(10, 'Sojadrink 1 L',             '8710000000103', 3, 'pak',    4,  20),
(11, 'Yoghurt naturel 1 L',       '8710000000110', 3, 'pak',    4,  25),
-- 4 Bakkerij en banket
(12, 'Volkorenbrood',             '8710000000127', 4, 'brood', 10,  30),
(13, 'Krentenbollen 6 stuks',     '8710000000134', 4, 'zak',    6,  18),
(14, 'Glutenvrij brood',          '8710000000141', 4, 'brood',  8,   6),
-- 5 Frisdrank, sappen, koffie en thee
(15, 'Sinaasappelsap 1 L',        '8710000000158', 5, 'pak',    5,  40),
(16, 'Koffie 250 g',              '8710000000165', 5, 'pak',   30,  22),
(17, 'Thee 20 zakjes',            '8710000000172', 5, 'doos',  20,  28),
-- 6 Pasta, rijst en wereldkeuken
(18, 'Spaghetti 500 g',           '8710000000189', 6, 'pak',    5,  65),
(19, 'Rijst 1 kg',                '8710000000196', 6, 'zak',   12,  45),
(20, 'Noodles',                   '8710000000202', 6, 'pak',    3,  30),
-- 7 Soepen, sauzen, kruiden en olie
(21, 'Tomatensoep in blik',       '8710000000219', 7, 'blik',   3,  50),
(22, 'Pastasaus',                 '8710000000226', 7, 'pot',    4,  40),
(23, 'Zonnebloemolie 1 L',        '8710000000233', 7, 'fles',  30,  20),
-- 8 Snoep, koek, chips en chocolade
(24, 'Speculaas',                 '8710000000240', 8, 'pak',    8,  35),
(25, 'Chocoladereep',             '8710000000257', 8, 'reep',   4,  50),
(26, 'Chips naturel',             '8710000000264', 8, 'zak',    3,  25),
-- 9 Baby, verzorging en hygiëne
(27, 'Luiers maat 4',             '8710000000271', 9, 'pak',   30,  15),
(28, 'Babyvoeding fruithapje',    '8710000000288', 9, 'potje',  1,  40),
(29, 'Tandpasta',                 '8710000000295', 9, 'tube',  50,  30),
(30, 'Douchegel',                 '8710000000301', 9, 'fles',  20,  25);

INSERT INTO product_leverancier (product_id, leverancier_id) VALUES
(1,2),(1,3),(2,3),(2,1),(3,3),(4,1),(4,2),
(5,1),(5,5),(6,1),(7,2),
(8,5),(8,1),(9,5),(10,1),(11,5),
(12,4),(13,4),(14,4),(14,1),
(15,1),(15,2),(16,2),(16,8),(17,2),(17,8),
(18,2),(18,7),(19,2),(19,7),(20,1),
(21,2),(22,1),(22,2),(23,2),
(24,1),(24,8),(25,1),(26,1),
(27,6),(28,6),(28,1),(29,6),(29,7),(30,6),(30,7);

INSERT INTO levering (leverancier_id, product_id, aantal, leverdatum, houdbaar_tot, ingevoerd_door) VALUES
(3, 1, 30, '2026-11-23', '2026-12-31', 1),
(3, 2, 40, '2026-11-23', '2026-12-20', 1),
(3, 3, 25, '2026-11-30', '2026-12-21', 1),
(1, 4, 48, '2026-11-24', '2027-11-01', 1),
(5, 8, 60, '2026-11-25', '2026-12-09', 1),
(5, 9, 30, '2026-11-25', '2026-12-15', 1),
(5, 11, 24, '2026-12-02', '2026-12-16', 1),
(1, 5, 20, '2026-11-26', '2026-12-26', 1),
(1, 6, 18, '2026-11-26', '2026-12-10', 1),
(2, 7, 15, '2026-11-26', '2027-02-01', 1),
(4, 12, 30, '2026-12-03', '2026-12-06', 1),
(4, 13, 18, '2026-12-03', '2026-12-07', 1),
(4, 14, 6,  '2026-12-03', '2026-12-10', 1),
(2, 15, 36, '2026-11-27', '2027-03-01', 1),
(8, 16, 20, '2026-11-28', '2027-06-01', 1),
(8, 17, 25, '2026-11-28', '2027-09-01', 1),
(2, 18, 60, '2026-11-24', '2027-10-01', 1),
(7, 19, 40, '2026-11-24', '2027-10-01', 1),
(1, 20, 30, '2026-12-01', '2027-05-01', 1),
(2, 21, 48, '2026-11-24', '2028-01-01', 1),
(1, 22, 36, '2026-12-01', '2027-08-01', 1),
(2, 23, 20, '2026-12-01', '2027-12-01', 1),
(8, 24, 30, '2026-11-28', '2027-03-01', 1),
(1, 25, 50, '2026-12-01', '2027-06-01', 1),
(1, 26, 25, '2026-12-01', '2027-02-01', 1),
(6, 27, 15, '2026-11-30', NULL,         1),
(6, 28, 40, '2026-11-30', '2027-05-01', 1),
(6, 29, 30, '2026-11-30', '2028-01-01', 1),
(7, 30, 25, '2026-12-02', '2028-01-01', 1),
(1, 10, 20, '2026-12-04', '2027-01-15', 1);

INSERT INTO klant (id, gezinsnaam, straat, huisnummer, postcode, plaats, telefoon, aantal_volwassenen, aantal_kinderen, aantal_babys, actief, ingeschreven_op) VALUES
(1,  'Familie Peters',    'Lingedijk',      '4',   '4191 LA', 'Geldermalsen', '06-10000001', 2, 2, 0, 1, '2026-03-12'),
(2,  'Familie Yilmaz',    'Stationsweg',    '22',  '4191 KA', 'Geldermalsen', '06-10000002', 2, 3, 1, 1, '2026-05-02'),
(3,  'Mevrouw Hendriks',  'Rozenstraat',    '9',   '4191 BX', 'Geldermalsen', '06-10000003', 1, 0, 0, 1, '2026-01-20'),
(4,  'Familie Mohamed',   'Tielerweg',      '130', '4191 PL', 'Geldermalsen', '06-10000004', 2, 1, 1, 1, '2026-08-14'),
(5,  'Familie de Boer',   'Kastanjelaan',   '17',  '4194 TA', 'Meteren',      '06-10000005', 1, 2, 0, 1, '2026-06-30'),
(6,  'Familie Nowak',     'Kerkweg',        '5',   '4197 HB', 'Tricht',       '06-10000006', 2, 0, 1, 1, '2026-09-08'),
(7,  'Meneer Visser',     'Molenstraat',    '31',  '4191 AN', 'Geldermalsen', '06-10000007', 1, 0, 0, 1, '2026-10-01'),
(8,  'Familie Osei',      'Beesdseweg',     '64',  '4191 PE', 'Geldermalsen', '06-10000008', 2, 4, 0, 1, '2026-02-17'),
(9,  'Familie Smits',     'Waalstraat',     '2',   '4194 WA', 'Meteren',      '06-10000009', 2, 1, 0, 1, '2026-07-21'),
(10, 'Mevrouw Lambrecht', 'Julianastraat',  '48',  '4191 CM', 'Geldermalsen', '06-10000010', 1, 1, 0, 0, '2025-11-03');

INSERT INTO wens (id, naam) VALUES
(1, 'Geen varkensvlees'),
(2, 'Allergie gluten'),
(3, 'Allergie pinda'),
(4, 'Allergie schaaldieren'),
(5, 'Allergie hazelnoten'),
(6, 'Allergie lactose'),
(7, 'Allergie overig'),
(8, 'Veganistisch'),
(9, 'Vegetarisch');

INSERT INTO klant_wens (klant_id, wens_id, toelichting) VALUES
(2, 1, NULL),
(4, 1, NULL),
(4, 6, NULL),
(5, 9, NULL),
(6, 2, NULL),
(8, 1, NULL),
(8, 7, 'Allergie voor kiwi'),
(9, 8, NULL);

-- Vorige week (donderdag 3 december 2026): pakketten zijn samengesteld en uitgegeven
INSERT INTO pakket (id, pakketnummer, klant_id, samenstel_datum, uitgifte_datum, status, samengesteld_door) VALUES
(1, 'VB-2026-0001', 1, '2026-12-03', '2026-12-04', 'uitgegeven', 2),
(2, 'VB-2026-0002', 2, '2026-12-03', '2026-12-04', 'uitgegeven', 2),
(3, 'VB-2026-0003', 3, '2026-12-03', '2026-12-04', 'uitgegeven', 3),
-- Deze week (donderdag 10 december 2026): twee pakketten in de maak
(4, 'VB-2026-0004', 1, '2026-12-10', NULL, 'in_samenstelling', 2),  -- compleet
(5, 'VB-2026-0005', 4, '2026-12-10', NULL, 'in_samenstelling', 3);  -- nog niet compleet

INSERT INTO pakket_product (pakket_id, product_id, aantal) VALUES
(1,1,1),(1,5,1),(1,8,2),(1,12,1),(1,15,1),(1,18,2),(1,21,1),(1,24,1),(1,29,1),
(2,1,2),(2,7,1),(2,8,3),(2,9,1),(2,12,2),(2,15,2),(2,19,1),(2,22,2),(2,25,2),(2,27,1),(2,28,4),
(3,2,1),(3,5,1),(3,11,1),(3,13,1),(3,17,1),(3,20,1),(3,21,1),
(4,1,1),(4,2,1),(4,5,1),(4,8,2),(4,12,1),(4,15,1),(4,18,1),(4,22,1),(4,24,1),(4,30,1),
(5,3,1),(5,10,2),(5,12,1),(5,19,1);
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
-- =============================================================
-- Voedselbank Geldermalsen - uitbreiding dag 3
-- Wensen-check: voor welke wensen van klanten is een product NIET geschikt?
-- Dit bestand kun je los importeren in phpMyAdmin (tabblad Importeren of SQL).
-- Bestaande gegevens blijven staan; dit bestand mag je vaker importeren.
-- =============================================================
USE voedselbank;

CREATE TABLE IF NOT EXISTS product_niet_geschikt (
    product_id INT NOT NULL,
    wens_id    INT NOT NULL,
    PRIMARY KEY (product_id, wens_id),
    CONSTRAINT fk_png_product FOREIGN KEY (product_id) REFERENCES product(id) ON DELETE CASCADE,
    CONSTRAINT fk_png_wens    FOREIGN KEY (wens_id)    REFERENCES wens(id)    ON DELETE CASCADE
);

-- Extra testproduct met varkensvlees, om de wensen-check te kunnen laten zien
INSERT IGNORE INTO product (naam, ean, categorie_id, eenheid, porties_per_eenheid, voorraad)
SELECT 'Rookworst (varkensvlees)', '8710000000318', id, 'stuk', 4, 20 FROM categorie WHERE naam = 'Kaas, vleeswaren';

-- Testdata: koppeling op EAN-code en naam van de wens, zodat het ook werkt als de id's bij jou anders zijn
INSERT IGNORE INTO product_niet_geschikt (product_id, wens_id)
SELECT p.id, w.id
FROM (
    SELECT '8710000000318' AS ean, 'Geen varkensvlees' AS wens UNION ALL
    SELECT '8710000000318', 'Vegetarisch' UNION ALL
    SELECT '8710000000318', 'Veganistisch' UNION ALL
    SELECT '8710000000066', 'Vegetarisch' UNION ALL      -- kipfilet
    SELECT '8710000000066', 'Veganistisch' UNION ALL
    SELECT '8710000000059', 'Veganistisch' UNION ALL     -- jonge kaas
    SELECT '8710000000059', 'Allergie lactose' UNION ALL
    SELECT '8710000000073', 'Veganistisch' UNION ALL     -- smeerkaas
    SELECT '8710000000073', 'Allergie lactose' UNION ALL
    SELECT '8710000000080', 'Veganistisch' UNION ALL     -- melk
    SELECT '8710000000080', 'Allergie lactose' UNION ALL
    SELECT '8710000000097', 'Veganistisch' UNION ALL     -- eieren
    SELECT '8710000000110', 'Veganistisch' UNION ALL     -- yoghurt
    SELECT '8710000000110', 'Allergie lactose' UNION ALL
    SELECT '8710000000127', 'Allergie gluten' UNION ALL  -- volkorenbrood
    SELECT '8710000000134', 'Allergie gluten' UNION ALL  -- krentenbollen
    SELECT '8710000000189', 'Allergie gluten' UNION ALL  -- spaghetti
    SELECT '8710000000202', 'Allergie gluten' UNION ALL  -- noodles
    SELECT '8710000000240', 'Allergie gluten' UNION ALL  -- speculaas
    SELECT '8710000000240', 'Veganistisch' UNION ALL
    SELECT '8710000000257', 'Allergie hazelnoten' UNION ALL -- chocoladereep
    SELECT '8710000000257', 'Allergie lactose' UNION ALL
    SELECT '8710000000257', 'Veganistisch'
) k
JOIN product p ON p.ean = k.ean
JOIN wens w ON w.naam = k.wens;
