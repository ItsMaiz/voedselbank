<?php
// Eis 2: leveringen van een specifiek product van een bepaalde leverancier invoeren
require_once __DIR__ . '/includes/auth.php';
$g = vereis_rol([ROL_MANAGEMENT]);

$invoer = ['leverancier_id' => '', 'product_id' => '', 'aantal' => '', 'leverdatum' => date('Y-m-d'), 'houdbaar_tot' => ''];
$fouten = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    controleer_csrf();
    foreach ($invoer as $k => $_) {
        $invoer[$k] = trim($_POST[$k] ?? '');
    }
    if (!(int)$invoer['leverancier_id']) $fouten[] = 'Kies een leverancier.';
    if (!(int)$invoer['product_id']) $fouten[] = 'Kies een product.';
    if (filter_var($invoer['aantal'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) === false) $fouten[] = 'Aantal moet 1 of meer zijn.';
    if (!DateTime::createFromFormat('Y-m-d', $invoer['leverdatum'])) $fouten[] = 'Vul een geldige leverdatum in.';
    elseif ($invoer['leverdatum'] > date('Y-m-d')) $fouten[] = 'Leverdatum kan niet in de toekomst liggen.';
    if ($invoer['houdbaar_tot'] !== '' && $invoer['houdbaar_tot'] < $invoer['leverdatum']) $fouten[] = 'Houdbaarheidsdatum ligt voor de leverdatum.';

    if (!$fouten) {
        $pdo = db();
        $pdo->beginTransaction();
        try {
            $pdo->prepare('INSERT INTO levering (leverancier_id, product_id, aantal, leverdatum, houdbaar_tot, ingevoerd_door) VALUES (?,?,?,?,?,?)')
                ->execute([(int)$invoer['leverancier_id'], (int)$invoer['product_id'], (int)$invoer['aantal'],
                           $invoer['leverdatum'], $invoer['houdbaar_tot'] ?: null, $g['id']]);
            // Voorraad ophogen en leverancier aan product koppelen als dat nog niet zo was
            $pdo->prepare('UPDATE product SET voorraad = voorraad + ? WHERE id = ?')->execute([(int)$invoer['aantal'], (int)$invoer['product_id']]);
            $pdo->prepare('INSERT IGNORE INTO product_leverancier (product_id, leverancier_id) VALUES (?, ?)')->execute([(int)$invoer['product_id'], (int)$invoer['leverancier_id']]);
            $pdo->commit();
            melding('Levering opgeslagen en voorraad bijgewerkt.');
            doorsturen('leveringen.php');
        } catch (PDOException $ex) {
            $pdo->rollBack();
            $fouten[] = 'Opslaan is mislukt.';
        }
    }
}

$leveranciers = db()->query('SELECT id, bedrijfsnaam FROM leverancier WHERE actief = 1 ORDER BY bedrijfsnaam')->fetchAll();
$producten = db()->query('SELECT p.id, p.naam, c.naam AS categorie,
                                 GROUP_CONCAT(pl.leverancier_id) AS leverancier_ids
                          FROM product p JOIN categorie c ON c.id = p.categorie_id
                          LEFT JOIN product_leverancier pl ON pl.product_id = p.id
                          WHERE p.actief = 1 GROUP BY p.id ORDER BY c.id, p.naam')->fetchAll();

$filter_lev = (int)($_GET['leverancier'] ?? 0);
$sql = 'SELECT lv.*, l.bedrijfsnaam, p.naam AS product, p.eenheid, c.naam AS categorie,
               lv.aantal * p.porties_per_eenheid AS porties
        FROM levering lv
        JOIN leverancier l ON l.id = lv.leverancier_id
        JOIN product p ON p.id = lv.product_id
        JOIN categorie c ON c.id = p.categorie_id';
$params = [];
if ($filter_lev) { $sql .= ' WHERE lv.leverancier_id = ?'; $params[] = $filter_lev; }
$sql .= ' ORDER BY lv.leverdatum DESC, lv.id DESC LIMIT 100';
$stmt = db()->prepare($sql);
$stmt->execute($params);
$leveringen = $stmt->fetchAll();

$paginatitel = 'Leveringen';
require __DIR__ . '/includes/header.php';
?>
<h1 class="h3 mb-3">Leveringen</h1>
<?php if ($fouten): ?><div class="alert alert-danger"><ul class="mb-0"><?php foreach ($fouten as $f): ?><li><?= e($f) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
<form method="post" class="card card-body bg-white mb-4">
    <?= csrf_veld() ?>
    <h2 class="h5">Nieuwe levering invoeren</h2>
    <div class="row g-3">
        <div class="col-md-3"><label class="form-label">Leverancier *</label>
            <select class="form-select" name="leverancier_id" id="leverancier" required>
                <option value="">Kies...</option>
                <?php foreach ($leveranciers as $l): ?><option value="<?= $l['id'] ?>" <?= $l['id'] == $invoer['leverancier_id'] ? 'selected' : '' ?>><?= e($l['bedrijfsnaam']) ?></option><?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-3"><label class="form-label">Product *</label>
            <select class="form-select" name="product_id" id="product" required>
                <option value="">Kies...</option>
                <?php foreach ($producten as $p): ?><option value="<?= $p['id'] ?>" data-leveranciers=",<?= e($p['leverancier_ids']) ?>," <?= $p['id'] == $invoer['product_id'] ? 'selected' : '' ?>><?= e($p['naam']) ?> (<?= e($p['categorie']) ?>)</option><?php endforeach; ?>
            </select>
            <div class="form-check mt-1"><input class="form-check-input" type="checkbox" id="alleProducten"><label class="form-check-label small" for="alleProducten">Toon alle producten</label></div>
        </div>
        <div class="col-md-2"><label class="form-label">Aantal *</label><input class="form-control" type="number" min="1" name="aantal" value="<?= e($invoer['aantal']) ?>" required></div>
        <div class="col-md-2"><label class="form-label">Leverdatum *</label><input class="form-control" type="date" name="leverdatum" value="<?= e($invoer['leverdatum']) ?>" max="<?= date('Y-m-d') ?>" required></div>
        <div class="col-md-2"><label class="form-label">Houdbaar tot</label><input class="form-control" type="date" name="houdbaar_tot" value="<?= e($invoer['houdbaar_tot']) ?>"></div>
    </div>
    <div class="mt-3"><button class="btn btn-vb">Levering opslaan</button></div>
</form>

<div class="d-flex justify-content-between align-items-center mb-2">
    <h2 class="h5 mb-0">Laatste leveringen</h2>
    <form method="get" class="d-flex gap-2">
        <select class="form-select form-select-sm" name="leverancier" onchange="this.form.submit()">
            <option value="0">Alle leveranciers</option>
            <?php foreach ($leveranciers as $l): ?><option value="<?= $l['id'] ?>" <?= $l['id'] == $filter_lev ? 'selected' : '' ?>><?= e($l['bedrijfsnaam']) ?></option><?php endforeach; ?>
        </select>
    </form>
</div>
<table class="table table-striped bg-white">
    <thead><tr><th>Datum</th><th>Leverancier</th><th>Product</th><th>Categorie</th><th>Aantal</th><th>Porties</th><th>Houdbaar tot</th></tr></thead>
    <tbody>
    <?php foreach ($leveringen as $lv): ?>
        <tr>
            <td><?= datum_nl($lv['leverdatum']) ?></td>
            <td><?= e($lv['bedrijfsnaam']) ?></td>
            <td><?= e($lv['product']) ?></td>
            <td class="small"><?= e($lv['categorie']) ?></td>
            <td><?= (int)$lv['aantal'] ?> <?= e($lv['eenheid']) ?></td>
            <td><?= (float)$lv['porties'] ?></td>
            <td><?= datum_nl($lv['houdbaar_tot']) ?></td>
        </tr>
    <?php endforeach; ?>
    <?php if (!$leveringen): ?><tr><td colspan="7" class="text-center text-muted">Nog geen leveringen.</td></tr><?php endif; ?>
    </tbody>
</table>
<script>
// Toon alleen producten die bij de gekozen leverancier horen
const lev = document.getElementById('leverancier');
const prod = document.getElementById('product');
const alle = document.getElementById('alleProducten');
function filterProducten() {
    for (const o of prod.options) {
        if (!o.value) continue;
        o.hidden = !alle.checked && lev.value !== '' && !o.dataset.leveranciers.includes(',' + lev.value + ',');
    }
    if (prod.selectedOptions[0] && prod.selectedOptions[0].hidden) prod.value = '';
}
lev.addEventListener('change', filterProducten);
alle.addEventListener('change', filterProducten);
filterProducten();
</script>
<?php require __DIR__ . '/includes/footer.php'; ?>
