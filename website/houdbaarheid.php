<?php
// Dag 4: houdbaarheid. Overzicht van leveringen die over datum zijn of bijna over datum gaan.
// De lijst rekent met de datum van vandaag en is dus elke dag vanzelf bijgewerkt.
// De magazijnmedewerker haalt wat over datum is uit de schappen en boekt het hier uit de voorraad.
require_once __DIR__ . '/includes/auth.php';
$g = vereis_rol([ROL_MAGAZIJN]);

// Controle of de uitbreiding van de database (05_dag4_houdbaarheid.sql) al is geimporteerd
$klaar = (bool)db()->query("SHOW COLUMNS FROM levering LIKE 'afgeboekt_op'")->fetch();

if ($klaar && $_SERVER['REQUEST_METHOD'] === 'POST') {
    controleer_csrf();
    $levering_id = (int)($_POST['levering_id'] ?? 0);
    $aantal = filter_var($_POST['aantal'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);
    $pdo = db();
    $pdo->beginTransaction();
    try {
        // Rij van het product vergrendelen, zodat de voorraad klopt als twee mensen tegelijk werken
        $stmt = $pdo->prepare(
            'SELECT lv.aantal, lv.product_id, p.naam, p.voorraad
             FROM levering lv JOIN product p ON p.id = lv.product_id
             WHERE lv.id = ? AND lv.houdbaar_tot < CURDATE() AND lv.afgeboekt_op IS NULL FOR UPDATE'
        );
        $stmt->execute([$levering_id]);
        $lv = $stmt->fetch();
        if (!$lv) {
            $pdo->rollBack();
            melding('Deze levering is niet over datum of is al afgehandeld.', 'danger');
        } elseif ($aantal === false || $aantal > min((int)$lv['aantal'], (int)$lv['voorraad'])) {
            $pdo->rollBack();
            melding('Vul een aantal in van 0 tot en met ' . min((int)$lv['aantal'], (int)$lv['voorraad']) . ' (niet meer dan er geleverd is en niet meer dan de voorraad).', 'danger');
        } else {
            $pdo->prepare('UPDATE product SET voorraad = voorraad - ? WHERE id = ?')->execute([$aantal, $lv['product_id']]);
            $pdo->prepare('UPDATE levering SET afgeboekt_aantal = ?, afgeboekt_op = NOW(), afgeboekt_door = ? WHERE id = ?')
                ->execute([$aantal, $g['id'], $levering_id]);
            $pdo->commit();
            melding($aantal . ' x ' . $lv['naam'] . ' uit de voorraad gehaald (over datum).');
        }
    } catch (PDOException $ex) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        melding('Opslaan is mislukt.', 'danger');
    }
    doorsturen('houdbaarheid.php');
}

$over = $bijna = $afgehandeld = [];
if ($klaar) {
    $basis = 'SELECT lv.id, lv.aantal, lv.leverdatum, lv.houdbaar_tot, lv.afgeboekt_aantal, lv.afgeboekt_op,
                     p.naam AS product, p.voorraad, p.eenheid, c.naam AS categorie, l.bedrijfsnaam AS leverancier
              FROM levering lv
              JOIN product p ON p.id = lv.product_id
              JOIN categorie c ON c.id = p.categorie_id
              JOIN leverancier l ON l.id = lv.leverancier_id ';
    $over = db()->query($basis . 'WHERE lv.houdbaar_tot < CURDATE() AND lv.afgeboekt_op IS NULL AND p.actief = 1 ORDER BY lv.houdbaar_tot, p.naam')->fetchAll();
    $bijna = db()->query($basis . 'WHERE lv.houdbaar_tot BETWEEN CURDATE() AND CURDATE() + INTERVAL 7 DAY AND p.actief = 1 AND p.voorraad > 0 ORDER BY lv.houdbaar_tot, p.naam')->fetchAll();
    $afgehandeld = db()->query($basis . 'WHERE lv.afgeboekt_op >= CURDATE() - INTERVAL 30 DAY ORDER BY lv.afgeboekt_op DESC')->fetchAll();
}

$paginatitel = 'Houdbaarheid';
require __DIR__ . '/includes/header.php';
?>
<h1 class="h3 mb-1">Houdbaarheid</h1>
<p class="text-muted">Stand van vandaag, <?= datum_nl(date('Y-m-d')) ?>. Deze lijst wordt elke dag vanzelf bijgewerkt.</p>

<?php if (!$klaar): ?>
    <div class="alert alert-warning">Importeer eerst het bestand <code>database/05_dag4_houdbaarheid.sql</code> in phpMyAdmin. Daarna werkt deze pagina.</div>
<?php else: ?>

<div class="card mb-4">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span>Over datum: uit de voorraad halen</span>
        <span class="badge <?= $over ? 'bg-danger' : 'bg-success' ?>"><?= count($over) ?></span>
    </div>
    <?php if (!$over): ?>
        <div class="card-body text-muted">Er staat niets in de voorraad dat over datum is.</div>
    <?php else: ?>
    <div class="table-responsive">
    <table class="table table-sm align-middle mb-0">
        <thead><tr><th>Product</th><th>Leverancier</th><th>Houdbaar tot</th><th class="text-end">Geleverd</th><th class="text-end">Voorraad nu</th><th style="width: 290px">Hoeveel haal je uit het schap?</th></tr></thead>
        <tbody>
        <?php foreach ($over as $r): $max = min((int)$r['aantal'], (int)$r['voorraad']); ?>
            <tr>
                <td><?= e($r['product']) ?><br><span class="text-muted small"><?= e($r['categorie']) ?></span></td>
                <td><?= e($r['leverancier']) ?></td>
                <td><span class="badge bg-danger"><?= datum_nl($r['houdbaar_tot']) ?></span></td>
                <td class="text-end"><?= (int)$r['aantal'] ?></td>
                <td class="text-end"><?= (int)$r['voorraad'] ?></td>
                <td>
                    <form method="post" class="d-flex gap-2">
                        <?= csrf_veld() ?><input type="hidden" name="levering_id" value="<?= $r['id'] ?>">
                        <input class="form-control form-control-sm" style="width: 90px" type="number" name="aantal" min="0" max="<?= $max ?>" value="<?= $max ?>" required aria-label="Aantal <?= e($r['product']) ?>">
                        <button class="btn btn-sm btn-danger">Uit voorraad halen</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>
    <div class="card-footer small text-muted">Tel wat er van deze levering nog in het schap ligt en vul dat aantal in. Ligt er niets meer, vul dan 0 in: de levering verdwijnt dan uit deze lijst.</div>
    <?php endif; ?>
</div>

<div class="card mb-4">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span>Bijna over datum (binnen 7 dagen): eerst gebruiken</span>
        <span class="badge bg-warning text-dark"><?= count($bijna) ?></span>
    </div>
    <?php if (!$bijna): ?>
        <div class="card-body text-muted">Er gaat de komende 7 dagen niets over datum.</div>
    <?php else: ?>
    <div class="table-responsive">
    <table class="table table-sm align-middle mb-0">
        <thead><tr><th>Product</th><th>Leverancier</th><th>Houdbaar tot</th><th class="text-end">Geleverd</th><th class="text-end">Voorraad nu</th></tr></thead>
        <tbody>
        <?php foreach ($bijna as $r): ?>
            <tr>
                <td><?= e($r['product']) ?><br><span class="text-muted small"><?= e($r['categorie']) ?></span></td>
                <td><?= e($r['leverancier']) ?></td>
                <td><span class="badge bg-warning text-dark"><?= datum_nl($r['houdbaar_tot']) ?></span></td>
                <td class="text-end"><?= (int)$r['aantal'] ?></td>
                <td class="text-end"><?= (int)$r['voorraad'] ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>
    <?php endif; ?>
</div>

<div class="card">
    <div class="card-header">Afgehandeld in de laatste 30 dagen</div>
    <?php if (!$afgehandeld): ?>
        <div class="card-body text-muted">Nog niets afgehandeld.</div>
    <?php else: ?>
    <div class="table-responsive">
    <table class="table table-sm align-middle mb-0">
        <thead><tr><th>Afgehandeld op</th><th>Product</th><th>Houdbaar tot</th><th class="text-end">Uit voorraad gehaald</th></tr></thead>
        <tbody>
        <?php foreach ($afgehandeld as $r): ?>
            <tr>
                <td><?= datum_nl(substr($r['afgeboekt_op'], 0, 10)) ?></td>
                <td><?= e($r['product']) ?></td>
                <td><?= datum_nl($r['houdbaar_tot']) ?></td>
                <td class="text-end"><?= (int)$r['afgeboekt_aantal'] ?> <?= e($r['eenheid']) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>
    <?php endif; ?>
</div>
<?php endif; ?>
<?php require __DIR__ . '/includes/footer.php'; ?>
