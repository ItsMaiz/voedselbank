<?php
// Dag 3: sticker en paklijst afdrukken (uit de casus: sticker met pakketnummer, naam klant en uitgiftedatum,
// en een lijst met uitgereikte producten in de doos)
require_once __DIR__ . '/includes/auth.php';
$g = vereis_rol([ROL_MAGAZIJN]);

$id = (int)($_GET['id'] ?? 0);
$stmt = db()->prepare('SELECT pk.*, k.gezinsnaam, k.aantal_volwassenen, k.aantal_kinderen, k.aantal_babys
                       FROM pakket pk JOIN klant k ON k.id = pk.klant_id WHERE pk.id = ?');
$stmt->execute([$id]);
$pakket = $stmt->fetch();
if (!$pakket) doorsturen('pakketten.php');

$stmt = db()->prepare('SELECT c.naam AS categorie, p.naam, p.eenheid, pp.aantal
                       FROM pakket_product pp JOIN product p ON p.id = pp.product_id JOIN categorie c ON c.id = p.categorie_id
                       WHERE pp.pakket_id = ? ORDER BY c.id, p.naam');
$stmt->execute([$id]);
$inhoud = $stmt->fetchAll();

$stmt = db()->prepare('SELECT is_compleet FROM v_pakket_compleetheid WHERE pakket_id = ?');
$stmt->execute([$id]);
$compleet = (bool)$stmt->fetchColumn();

// Uitgiftedatum: als het pakket nog niet is uitgegeven, de vrijdag na het samenstellen
$uitgifte = $pakket['uitgifte_datum'] ?: date('Y-m-d', strtotime($pakket['samenstel_datum'] . ' +1 day'));
?>
<!DOCTYPE html>
<html lang="nl">
<head>
    <meta charset="utf-8">
    <title>Paklijst <?= e($pakket['pakketnummer']) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { padding: 2rem; }
        .sticker { border: 3px dashed #333; padding: 1.2rem 1.5rem; max-width: 420px; margin-bottom: 2rem; }
        .sticker .nummer { font-size: 2rem; font-weight: bold; letter-spacing: .05em; }
        @media print { .geen-print { display: none; } body { padding: 0; } }
    </style>
</head>
<body>
<div class="geen-print mb-3">
    <button class="btn btn-dark" onclick="window.print()">Afdrukken</button>
    <a class="btn btn-link" href="pakket.php?id=<?= $id ?>">Terug naar pakket</a>
    <?php if (!$compleet): ?><div class="alert alert-warning mt-2">Let op: dit pakket is nog niet compleet.</div><?php endif; ?>
</div>

<div class="sticker">
    <div class="small text-uppercase">Voedselbank Geldermalsen</div>
    <div class="nummer"><?= e($pakket['pakketnummer']) ?></div>
    <div class="fs-5"><?= e($pakket['gezinsnaam']) ?></div>
    <div>Uitgiftedatum: <strong><?= datum_nl($uitgifte) ?></strong></div>
</div>

<h1 class="h4">Paklijst <?= e($pakket['pakketnummer']) ?></h1>
<p class="mb-1">Klant: <?= e($pakket['gezinsnaam']) ?> (<?= (int)$pakket['aantal_volwassenen'] ?> volw., <?= (int)$pakket['aantal_kinderen'] ?> kind., <?= (int)$pakket['aantal_babys'] ?> baby)</p>
<p>Samengesteld op <?= datum_nl($pakket['samenstel_datum']) ?> &middot; Uitgifte <?= datum_nl($uitgifte) ?></p>
<table class="table table-sm table-bordered" style="max-width: 700px">
    <thead><tr><th>Categorie</th><th>Product</th><th>Aantal</th><th style="width: 60px">✓</th></tr></thead>
    <tbody>
    <?php foreach ($inhoud as $r): ?>
        <tr><td><?= e($r['categorie']) ?></td><td><?= e($r['naam']) ?></td><td><?= (int)$r['aantal'] ?> <?= e($r['eenheid']) ?></td><td></td></tr>
    <?php endforeach; ?>
    <?php if (!$inhoud): ?><tr><td colspan="4" class="text-muted">Het pakket is nog leeg.</td></tr><?php endif; ?>
    </tbody>
</table>
<p class="small text-muted">Op de sticker en de paklijst staan alleen de gegevens die nodig zijn voor de uitgifte (AVG).</p>
</body>
</html>
