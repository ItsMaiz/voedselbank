<?php
// Eis 5: pakketten voor klanten aanmaken
require_once __DIR__ . '/includes/auth.php';
$g = vereis_rol([ROL_MAGAZIJN]);

$datum = gekozen_week_datum();
[$maandag, $zondag] = week_grenzen($datum);
$donderdag = donderdag_van_week($datum);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    controleer_csrf();
    $pdo = db();

    if (isset($_POST['klant_id'])) {
        $klant_id = (int)$_POST['klant_id'];
        // Een klant krijgt maximaal een pakket per week
        $stmt = $pdo->prepare('SELECT COUNT(*) FROM pakket WHERE klant_id = ? AND samenstel_datum BETWEEN ? AND ?');
        $stmt->execute([$klant_id, $maandag, $zondag]);
        $klant_ok = $pdo->prepare('SELECT COUNT(*) FROM klant WHERE id = ? AND actief = 1');
        $klant_ok->execute([$klant_id]);
        if ($stmt->fetchColumn() > 0) {
            melding('Deze klant heeft deze week al een pakket.', 'warning');
        } elseif (!$klant_ok->fetchColumn()) {
            melding('Kies een actieve klant.', 'danger');
        } else {
            $pdo->beginTransaction();
            $jaar = date('Y', strtotime($donderdag));
            $volgnr = $pdo->prepare("SELECT COALESCE(MAX(CAST(SUBSTRING(pakketnummer, 9) AS UNSIGNED)), 0) + 1 FROM pakket WHERE pakketnummer LIKE ? FOR UPDATE");
            $volgnr->execute(["VB-$jaar-%"]);
            $nummer = sprintf('VB-%s-%04d', $jaar, $volgnr->fetchColumn());
            $pdo->prepare('INSERT INTO pakket (pakketnummer, klant_id, samenstel_datum, samengesteld_door) VALUES (?, ?, ?, ?)')
                ->execute([$nummer, $klant_id, $donderdag, $g['id']]);
            $nieuw_id = $pdo->lastInsertId();
            $pdo->commit();
            melding("Pakket $nummer aangemaakt.");
            doorsturen('pakket.php?id=' . $nieuw_id);
        }
    }

    if (isset($_POST['verwijder_id'])) {
        $id = (int)$_POST['verwijder_id'];
        $pdo->beginTransaction();
        $stmt = $pdo->prepare("SELECT status FROM pakket WHERE id = ? FOR UPDATE");
        $stmt->execute([$id]);
        if ($stmt->fetchColumn() === 'uitgegeven') {
            $pdo->rollBack();
            melding('Een uitgegeven pakket kan niet verwijderd worden.', 'danger');
        } else {
            // Producten terug in de voorraad
            $pdo->prepare('UPDATE product p JOIN pakket_product pp ON pp.product_id = p.id SET p.voorraad = p.voorraad + pp.aantal WHERE pp.pakket_id = ?')->execute([$id]);
            $pdo->prepare('DELETE FROM pakket WHERE id = ?')->execute([$id]);
            $pdo->commit();
            melding('Pakket verwijderd; de producten zijn teruggezet in de voorraad.');
        }
    }
    doorsturen('pakketten.php?week=' . week_waarde($datum));
}

$stmt = db()->prepare(
    'SELECT pk.*, k.gezinsnaam, k.postcode,
            k.aantal_volwassenen + k.aantal_kinderen + k.aantal_babys AS gezinsgrootte,
            v.aantal_categorieen_aanwezig, v.aantal_categorieen_totaal, v.is_compleet,
            (SELECT COALESCE(SUM(aantal), 0) FROM pakket_product WHERE pakket_id = pk.id) AS aantal_producten
     FROM pakket pk
     JOIN klant k ON k.id = pk.klant_id
     JOIN v_pakket_compleetheid v ON v.pakket_id = pk.id
     WHERE pk.samenstel_datum BETWEEN ? AND ?
     ORDER BY pk.pakketnummer'
);
$stmt->execute([$maandag, $zondag]);
$pakketten = $stmt->fetchAll();

$stmt = db()->prepare(
    'SELECT k.id, k.gezinsnaam, k.postcode FROM klant k
     WHERE k.actief = 1 AND NOT EXISTS (SELECT 1 FROM pakket p WHERE p.klant_id = k.id AND p.samenstel_datum BETWEEN ? AND ?)
     ORDER BY k.gezinsnaam'
);
$stmt->execute([$maandag, $zondag]);
$klanten_zonder = $stmt->fetchAll();

$status_kleur = ['in_samenstelling' => 'warning', 'gereed' => 'success', 'uitgegeven' => 'secondary'];
$paginatitel = 'Pakketten';
require __DIR__ . '/includes/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
    <h1 class="h3 mb-0">Pakketten week <?= date('W', strtotime($datum)) ?> <small class="text-muted fs-6">(samenstellen op donderdag <?= datum_nl($donderdag) ?>)</small></h1>
    <form method="get"><input class="form-control" type="week" name="week" value="<?= week_waarde($datum) ?>" onchange="this.form.submit()"></form>
</div>

<form method="post" class="card card-body bg-white mb-4">
    <?= csrf_veld() ?>
    <input type="hidden" name="week" value="<?= week_waarde($datum) ?>">
    <h2 class="h5">Nieuw pakket aanmaken</h2>
    <div class="row g-2">
        <div class="col-md-8">
            <select class="form-select" name="klant_id" required>
                <option value="">Kies een klant zonder pakket deze week...</option>
                <?php foreach ($klanten_zonder as $k): ?><option value="<?= $k['id'] ?>"><?= e($k['gezinsnaam']) ?> (<?= e($k['postcode']) ?>)</option><?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-4"><button class="btn btn-vb w-100" <?= $klanten_zonder ? '' : 'disabled' ?>>Pakket aanmaken</button></div>
    </div>
</form>

<table class="table table-striped table-hover bg-white">
    <thead><tr><th>Pakketnummer</th><th>Klant</th><th>Gezin</th><th>Producten</th><th>Categorieën</th><th>Status</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($pakketten as $p): ?>
        <tr>
            <td><a href="pakket.php?id=<?= $p['id'] ?>"><?= e($p['pakketnummer']) ?></a></td>
            <td><?= e($p['gezinsnaam']) ?></td>
            <td><?= (int)$p['gezinsgrootte'] ?> pers.</td>
            <td><?= (int)$p['aantal_producten'] ?></td>
            <td>
                <?= (int)$p['aantal_categorieen_aanwezig'] ?>/<?= (int)$p['aantal_categorieen_totaal'] ?>
                <?= $p['is_compleet'] ? '<span class="badge bg-success">compleet</span>' : '<span class="badge bg-danger">niet compleet</span>' ?>
            </td>
            <td><span class="badge bg-<?= $status_kleur[$p['status']] ?>"><?= e(str_replace('_', ' ', $p['status'])) ?></span></td>
            <td class="text-end text-nowrap">
                <a class="btn btn-sm btn-outline-primary" href="pakket.php?id=<?= $p['id'] ?>">Openen</a>
                <?php if ($p['status'] !== 'uitgegeven'): ?>
                <form method="post" class="d-inline" onsubmit="return confirm('Pakket verwijderen?');">
                    <?= csrf_veld() ?><input type="hidden" name="week" value="<?= week_waarde($datum) ?>">
                    <button class="btn btn-sm btn-outline-danger" name="verwijder_id" value="<?= $p['id'] ?>">Verwijderen</button>
                </form>
                <?php endif; ?>
            </td>
        </tr>
    <?php endforeach; ?>
    <?php if (!$pakketten): ?><tr><td colspan="7" class="text-center text-muted">Nog geen pakketten deze week.</td></tr><?php endif; ?>
    </tbody>
</table>
<?php require __DIR__ . '/includes/footer.php'; ?>
