-- =============================================================
-- Voedselbank Geldermalsen - uitbreiding dag 5
-- Baby-check: bijhouden welke producten alleen voor gezinnen met een baby zijn (luiers, babyvoeding).
-- Dit bestand kun je los importeren in phpMyAdmin (tabblad Importeren of SQL).
-- Bestaande gegevens blijven staan; dit bestand mag je vaker importeren.
-- =============================================================
USE voedselbank;

ALTER TABLE product
    ADD COLUMN IF NOT EXISTS alleen_baby TINYINT(1) NOT NULL DEFAULT 0 COMMENT '1 = alleen voor gezinnen met een baby';

-- Testdata: de luiers en de babyvoeding (op EAN-code, zodat het ook werkt als de id's bij jou anders zijn)
UPDATE product SET alleen_baby = 1 WHERE ean IN ('8710000000271', '8710000000288');
