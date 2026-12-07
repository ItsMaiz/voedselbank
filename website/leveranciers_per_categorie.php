<?php
// Eis 3: overzicht van alle leveranciers die producten leveren in een specifieke productgroep
require_once __DIR__ . '/includes/auth.php';
$g = vereis_rol([ROL_MANAGEMENT]);

$categorieen = db()->query('SELECT * FROM categorie ORDER BY id')->fetchAll();
$categorie_id = (int)($_GET['categorie'] ?? ($categorieen[0]['id'] ?? 0));

$stmt = db()->prepare(
    'SELECT l.id, l.bedrijfsnaam, l.soort, l.plaats, l.contactpersoon, l.telefoon, l.email,
            GROUP_CONCAT(DISTINCT p.naam ORDER BY p.naam SEPARATOR ", ") AS producten,
            (SELECT COALESCE(SUM(lv.aantal * p2.porties_per_eenheid), 0)
               FROM levering lv JOIN product p2 ON p2.id = lv.product_id
              WHERE lv.leverancier_id = l.id AND p2.categorie_id = ?) AS geleverde_porties
     FROM leverancier l
     JOIN product_leverancier pl ON pl.leverancier_id = l.id
     JOIN product p ON p.id = pl.product_id
     WHERE p.categorie_id = ?
     GROUP BY l.id
     ORDER BY geleverde_porties DESC, l.bedrijfsnaam'
);
$stmt->execute([$categorie_id, $categorie_id]);
$rijen = $stmt->fetchAll();

$paginatitel = 'Leveranciers per productgroep';
require __DIR__ . '/includes/header.php';
?>
<h1 class="h3 mb-3">Leveranciers per productgroep</h1>
<form method="get" class="mb-3" style="max-width: 420px">
    <select class="form-select" name="categorie" onchange="this.form.submit()">
        <?php foreach ($categorieen as $c): ?><option value="<?= $c['id'] ?>" <?= $c['id'] == $categorie_id ? 'selected' : '' ?>><?= e($c['naam']) ?></option><?php endforeach; ?>
    </select>
</form>
<table class="table table-striped bg-white">
    <thead><tr><th>Leverancier</th><th>Soort</th><th>Plaats</th><th>Contact</th><th>Producten in deze groep</th><th>Geleverde porties</th></tr></thead>
    <tbody>
    <?php foreach ($rijen as $r): ?>
        <tr>
            <td><?= e($r['bedrijfsnaam']) ?></td>
            <td><?= e($r['soort']) ?></td>
            <td><?= e($r['plaats']) ?></td>
            <td class="small"><?= e($r['contactpersoon']) ?><br><?= e($r['telefoon']) ?></td>
            <td class="small"><?= e($r['producten']) ?></td>
            <td><?= (float)$r['geleverde_porties'] ?></td>
        </tr>
    <?php endforeach; ?>
    <?php if (!$rijen): ?><tr><td colspan="6" class="text-center text-muted">Geen leveranciers in deze productgroep.</td></tr><?php endif; ?>
    </tbody>
</table>
<p class="text-muted small">Totaal: <?= count($rijen) ?> leverancier(s).</p>
<?php require __DIR__ . '/includes/footer.php'; ?>
