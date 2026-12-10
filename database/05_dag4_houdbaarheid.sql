-- =============================================================
-- Voedselbank Geldermalsen - uitbreiding dag 4
-- Houdbaarheid: bijhouden welke leveringen die over datum zijn al uit de voorraad zijn gehaald.
-- Dit bestand kun je los importeren in phpMyAdmin (tabblad Importeren of SQL).
-- Bestaande gegevens blijven staan; dit bestand mag je vaker importeren.
-- =============================================================
USE voedselbank;

ALTER TABLE levering
    ADD COLUMN IF NOT EXISTS afgeboekt_aantal INT      NULL COMMENT 'Aantal dat uit de voorraad is gehaald omdat het over datum was',
    ADD COLUMN IF NOT EXISTS afgeboekt_op     DATETIME NULL COMMENT 'Wanneer de levering is afgehandeld',
    ADD COLUMN IF NOT EXISTS afgeboekt_door   INT      NULL COMMENT 'Gebruiker die het heeft afgehandeld';
