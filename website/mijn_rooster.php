<?php
// Gemeenschappelijk: medewerkers zien eenvoudig wanneer ze op welke functie zijn ingepland
require_once __DIR__ . '/includes/auth.php';
$g = vereis_rol(ALLE_ROLLEN);
vereis_planning_tijden();
werk_planning_bij(); // Dag 5: vaste weekdiensten lopen vanzelf door

$stmt = db()->prepare(
    'SELECT p.datum, p.begintijd, p.eindtijd, p.vast_id, f.naam AS functie, f.omschrijving,
            (SELECT GROUP_CONCAT(CONCAT(g2.voornaam, " ", g2.achternaam) ORDER BY g2.voornaam SEPARATOR ", ")
               FROM planning p2 JOIN gebruiker g2 ON g2.id = p2.gebruiker_id
              WHERE p2.datum = p.datum AND p2.functie_id = p.functie_id AND p2.gebruiker_id <> p.gebruiker_id) AS collegas
     FROM planning p JOIN functie f ON f.id = p.functie_id
     WHERE p.gebruiker_id = ? AND p.datum >= ?
     ORDER BY p.datum'
);
$stmt->execute([$g['id'], date('Y-m-d')]);
$diensten = $stmt->fetchAll();

$paginatitel = 'Mijn rooster';
require __DIR__ . '/includes/header.php';
?>
<h1 class="h3 mb-1">Mijn rooster</h1>
<p class="text-muted">Stand van vandaag, <?= datum_nl(date('Y-m-d')) ?>: je diensten voor de komende 4 weken. Vaste weekdiensten lopen vanzelf door.</p>
<?php if (!$diensten): ?>
    <div class="alert alert-info">Je bent nog niet ingepland. Geef je <a href="beschikbaarheid.php">beschikbaarheid</a> op, dan kan het management je inplannen.</div>
<?php else: ?>
    <div class="list-group" style="max-width: 720px">
    <?php foreach ($diensten as $d): ?>
        <div class="list-group-item">
            <div class="d-flex justify-content-between">
                <strong><?= $d['datum'] === date('Y-m-d') ? 'Vandaag, ' : '' ?><?= dagnaam($d['datum']) ?> <?= datum_nl($d['datum']) ?><?= tijden_tekst($d['begintijd'], $d['eindtijd']) ? ' &middot; ' . tijden_tekst($d['begintijd'], $d['eindtijd']) . ' uur' : '' ?></strong>
                <span class="badge bg-success align-self-center"><?= e($d['functie']) ?></span>
            </div>
            <div class="small text-muted"><?= e($d['omschrijving']) ?><?= $d['collegas'] ? ' &middot; samen met ' . e($d['collegas']) : '' ?><?= $d['vast_id'] ? ' &middot; vaste weekdienst' : '' ?></div>
        </div>
    <?php endforeach; ?>
    </div>
<?php endif; ?>
<?php require __DIR__ . '/includes/footer.php'; ?>
