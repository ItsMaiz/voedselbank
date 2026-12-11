-- =============================================================
-- Voedselbank Geldermalsen - uitbreiding dag 5 (feedback docent)
-- Planning met tijden, en vaste weekdiensten die elke week vanzelf doorlopen.
-- Dit bestand kun je los importeren in phpMyAdmin (tabblad Importeren of SQL).
-- Bestaande gegevens blijven staan; dit bestand mag je vaker importeren.
-- =============================================================
USE voedselbank;

-- Beschikbaarheid: van hoe laat tot hoe laat
ALTER TABLE beschikbaarheid
    ADD COLUMN IF NOT EXISTS van TIME NULL COMMENT 'Beschikbaar vanaf',
    ADD COLUMN IF NOT EXISTS tot TIME NULL COMMENT 'Beschikbaar tot';

-- Planning: begin- en eindtijd van de dienst; vast_id = komt uit een vaste weekdienst
ALTER TABLE planning
    ADD COLUMN IF NOT EXISTS begintijd TIME NULL,
    ADD COLUMN IF NOT EXISTS eindtijd  TIME NULL,
    ADD COLUMN IF NOT EXISTS vast_id   INT  NULL COMMENT 'Vaste weekdienst waar deze dienst uit komt';

-- Vaste weekdienst: deze medewerker staat elke week op deze weekdag op deze functie.
-- De website maakt hier elke dag de diensten voor de komende 4 weken van (zie werk_planning_bij in includes/functies.php).
CREATE TABLE IF NOT EXISTS planning_vast (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    weekdag         TINYINT NOT NULL COMMENT '1 = maandag ... 7 = zondag',
    functie_id      INT  NOT NULL,
    gebruiker_id    INT  NOT NULL,
    begintijd       TIME NOT NULL,
    eindtijd        TIME NOT NULL,
    actief          TINYINT(1) NOT NULL DEFAULT 1,
    gegenereerd_tot DATE NULL COMMENT 'Tot en met deze datum zijn de diensten al aangemaakt',
    UNIQUE KEY uk_vast_persoon_dag (weekdag, gebruiker_id),
    CONSTRAINT fk_vast_functie   FOREIGN KEY (functie_id)   REFERENCES functie(id),
    CONSTRAINT fk_vast_gebruiker FOREIGN KEY (gebruiker_id) REFERENCES gebruiker(id) ON DELETE CASCADE,
    CONSTRAINT chk_vast_weekdag CHECK (weekdag BETWEEN 1 AND 7),
    CONSTRAINT chk_vast_tijden  CHECK (eindtijd > begintijd)
);

-- Bestaande diensten zonder tijd krijgen de standaardtijd van de ochtenddienst
UPDATE planning SET begintijd = '09:00', eindtijd = '13:00' WHERE begintijd IS NULL;

-- Testdata (eis 16): elke werkdag andere mensen met andere tijden.
-- Koppeling op e-mailadres en naam van de functie, zodat het ook werkt als de id's bij jou anders zijn.
INSERT IGNORE INTO planning_vast (weekdag, functie_id, gebruiker_id, begintijd, eindtijd)
SELECT t.weekdag, f.id, g.id, t.begintijd, t.eindtijd
FROM (
    SELECT 1 AS weekdag, 'Medewerker inname' AS functie, 'magazijn2@voedselbank.test' AS email, '08:30' AS begintijd, '12:30' AS eindtijd UNION ALL
    SELECT 1, 'Chauffeur',          'mehmet@voedselbank.test',    '09:00', '12:00' UNION ALL
    SELECT 2, 'Medewerker inname',  'annelies@voedselbank.test',  '08:30', '12:30' UNION ALL
    SELECT 2, 'Magazijnmedewerker', 'magazijn@voedselbank.test',  '13:00', '17:00' UNION ALL
    SELECT 2, 'Chauffeur',          'ruud@voedselbank.test',      '10:00', '14:00' UNION ALL
    SELECT 3, 'Magazijnmedewerker', 'annelies@voedselbank.test',  '09:00', '13:00' UNION ALL
    SELECT 3, 'Medewerker inname',  'magazijn2@voedselbank.test', '13:00', '16:30' UNION ALL
    SELECT 4, 'Pakketsamensteller', 'magazijn@voedselbank.test',  '09:00', '15:00' UNION ALL
    SELECT 4, 'Pakketsamensteller', 'magazijn2@voedselbank.test', '09:00', '13:00' UNION ALL
    SELECT 4, 'Pakketsamensteller', 'annelies@voedselbank.test',  '12:00', '16:00' UNION ALL
    SELECT 5, 'Uitgifte',           'verdeler@voedselbank.test',  '10:00', '14:00' UNION ALL
    SELECT 5, 'Uitgifte',           'mehmet@voedselbank.test',    '10:00', '13:00' UNION ALL
    SELECT 5, 'Uitgifte',           'ruud@voedselbank.test',      '12:30', '16:00' UNION ALL
    SELECT 5, 'Magazijnmedewerker', 'annelies@voedselbank.test',  '08:30', '11:30' UNION ALL
    SELECT 6, 'Chauffeur',          'ruud@voedselbank.test',      '09:00', '11:00'
) t
JOIN functie f ON f.naam = t.functie
JOIN gebruiker g ON g.email = t.email;
