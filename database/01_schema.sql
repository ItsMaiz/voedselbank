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
