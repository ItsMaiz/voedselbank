<?php
// Gemeenschappelijk: medewerkers zien eenvoudig wanneer ze op welke functie zijn ingepland
require_once __DIR__ . '/includes/auth.php';
$g = vereis_rol(ALLE_ROLLEN);

$stmt = db()->prepare(
    'SELECT p.datum, f.naam AS functie, f.omschrijving,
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
<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
    <h1 class="h3 mb-0">Mijn rooster</h1>
    <a class="btn btn-primary" href="planning.php">Bekijk planning</a>
</div>
<?php if (!$diensten): ?>
    <div class="alert alert-info">Je bent nog niet ingepland. Geef je <a href="beschikbaarheid.php">beschikbaarheid</a> op, dan kan het management je inplannen.</div>
<?php else: ?>
    <div class="list-group" style="max-width: 720px">
    <?php foreach ($diensten as $d): ?>
        <div class="list-group-item">
            <div class="d-flex justify-content-between">
                <strong><?= dagnaam($d['datum']) ?> <?= datum_nl($d['datum']) ?></strong>
                <span class="badge bg-success align-self-center"><?= e($d['functie']) ?></span>
            </div>
            <div class="small text-muted"><?= e($d['omschrijving']) ?><?= $d['collegas'] ? ' &middot; samen met ' . e($d['collegas']) : '' ?></div>
        </div>
    <?php endforeach; ?>
    </div>
<?php endif; ?>
<?php require __DIR__ . '/includes/footer.php'; ?>
