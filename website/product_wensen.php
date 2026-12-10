<?php
// Dag 3: per product vastleggen voor welke wensen het NIET geschikt is (bijv. kaas -> allergie lactose, veganistisch).
// Deze gegevens gebruikt de wensen-check bij het vullen van een pakket.
require_once __DIR__ . '/includes/auth.php';
$g = vereis_rol([ROL_MAGAZIJN]);

$wensen = db()->query('SELECT id, naam FROM wens ORDER BY id')->fetchAll();
$categorie = (int)($_GET['categorie'] ?? $_POST['categorie'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    controleer_csrf();
    $pdo = db();
    $pdo->beginTransaction();
    $wis = $pdo->prepare('DELETE FROM product_niet_geschikt WHERE product_id = ?');
    $zet = $pdo->prepare('INSERT INTO product_niet_geschikt (product_id, wens_id) VALUES (?, ?)');
    $geldige_wensen = array_map('intval', array_column($wensen, 'id'));
    $baby = baby_check_aan() ? $pdo->prepare('UPDATE product SET alleen_baby = ? WHERE id = ?') : null; // Dag 5
    foreach (array_map('intval', $_POST['producten'] ?? []) as $pid) {
        $wis->execute([$pid]);
        if ($baby) $baby->execute([isset($_POST['baby'][$pid]) ? 1 : 0, $pid]);
        foreach (array_map('intval', $_POST['niet'][$pid] ?? []) as $wid) {
            if (in_array($wid, $geldige_wensen, true)) $zet->execute([$pid, $wid]);
        }
    }
    $pdo->commit();
    melding('Productkenmerken opgeslagen.');
    doorsturen('product_wensen.php?categorie=' . $categorie);
}

$categorieen = db()->query('SELECT id, naam FROM categorie ORDER BY id')->fetchAll();
$sql = 'SELECT p.id, p.naam, c.naam AS categorie, ' . (baby_check_aan() ? 'p.alleen_baby' : '0') . ' AS alleen_baby FROM product p JOIN categorie c ON c.id = p.categorie_id WHERE p.actief = 1';
$params = [];
if ($categorie) { $sql .= ' AND p.categorie_id = ?'; $params[] = $categorie; }
$stmt = db()->prepare($sql . ' ORDER BY c.id, p.naam');
$stmt->execute($params);
$producten = $stmt->fetchAll();

$huidig = [];
foreach (db()->query('SELECT product_id, wens_id FROM product_niet_geschikt')->fetchAll() as $r) {
    $huidig[$r['product_id']][] = (int)$r['wens_id'];
}

$paginatitel = 'Productkenmerken';
require __DIR__ . '/includes/header.php';
?>
<h1 class="h3 mb-1">Productkenmerken</h1>
<p class="text-muted">Vink aan voor welke wensen een product <strong>niet</strong> geschikt is. Bij het vullen van een pakket krijg je dan een waarschuwing.<?php if (baby_check_aan()): ?> In de blauwe kolom vink je aan welke producten alleen voor gezinnen met een baby zijn, zoals luiers.<?php endif; ?></p>
<form method="get" class="mb-3" style="max-width: 420px">
    <select class="form-select" name="categorie" onchange="this.form.submit()">
        <option value="0">Alle categorieën</option>
        <?php foreach ($categorieen as $c): ?><option value="<?= $c['id'] ?>" <?= $c['id'] == $categorie ? 'selected' : '' ?>><?= e($c['naam']) ?></option><?php endforeach; ?>
    </select>
</form>
<form method="post">
    <?= csrf_veld() ?><input type="hidden" name="categorie" value="<?= $categorie ?>">
    <div class="table-responsive">
    <table class="table table-sm table-bordered bg-white small align-middle">
        <thead class="table-light"><tr><th>Product</th><?php if (baby_check_aan()): ?><th class="text-center table-info">Alleen voor gezin met baby</th><?php endif; ?><?php foreach ($wensen as $w): ?><th class="text-center"><?= e($w['naam']) ?></th><?php endforeach; ?></tr></thead>
        <tbody>
        <?php foreach ($producten as $p): ?>
            <tr>
                <td><?= e($p['naam']) ?><input type="hidden" name="producten[]" value="<?= $p['id'] ?>"><br><span class="text-muted"><?= e($p['categorie']) ?></span></td>
                <?php if (baby_check_aan()): ?><td class="text-center table-info"><input class="form-check-input" type="checkbox" name="baby[<?= $p['id'] ?>]" value="1" <?= $p['alleen_baby'] ? 'checked' : '' ?> aria-label="<?= e($p['naam']) ?> alleen voor gezin met baby"></td><?php endif; ?>
                <?php foreach ($wensen as $w): ?>
                    <td class="text-center"><input class="form-check-input" type="checkbox" name="niet[<?= $p['id'] ?>][]" value="<?= $w['id'] ?>" <?= in_array((int)$w['id'], $huidig[$p['id']] ?? [], true) ? 'checked' : '' ?>></td>
                <?php endforeach; ?>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>
    <button class="btn btn-vb">Opslaan</button>
</form>
<?php require __DIR__ . '/includes/footer.php'; ?>
