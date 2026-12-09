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
