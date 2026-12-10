<?php
// Eis 6: producten aan een pakket toevoegen of verwijderen
// Eis 8: controle of het pakket compleet is (uit iedere categorie een product)
// Dag 3: wensen-check, houdbaarheid bij product kiezen, link naar paklijst/sticker
require_once __DIR__ . '/includes/auth.php';
$g = vereis_rol([ROL_MAGAZIJN]);

$id = (int)($_GET['id'] ?? 0);
$stmt = db()->prepare('SELECT pk.*, k.gezinsnaam, k.aantal_volwassenen, k.aantal_kinderen, k.aantal_babys
                       FROM pakket pk JOIN klant k ON k.id = pk.klant_id WHERE pk.id = ?');
$stmt->execute([$id]);
$pakket = $stmt->fetch();
if (!$pakket) doorsturen('pakketten.php');
$bewerkbaar = $pakket['status'] !== 'uitgegeven';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    controleer_csrf();
    $pdo = db();
    $actie = $_POST['actie'] ?? '';

    if (!$bewerkbaar) {
        melding('Een uitgegeven pakket kan niet meer aangepast worden.', 'danger');
    } elseif ($actie === 'toevoegen') {
        $product_id = (int)($_POST['product_id'] ?? 0);
        $aantal = filter_var($_POST['aantal'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if (!$product_id || !$aantal) {
            melding('Kies een product en een aantal van 1 of meer.', 'danger');
        } else {
            $pdo->beginTransaction();
            $stmt = $pdo->prepare('SELECT naam, voorraad, ' . (baby_check_aan() ? 'alleen_baby' : '0') . ' AS alleen_baby FROM product WHERE id = ? AND actief = 1 FOR UPDATE');
            $stmt->execute([$product_id]);
            $prod = $stmt->fetch();
            $conflict = $prod ? niet_geschikt_voor($product_id, (int)$pakket['klant_id']) : [];
            if (!$prod || $prod['voorraad'] < $aantal) {
                $pdo->rollBack();
                melding('Niet genoeg voorraad' . ($prod ? ' (nog ' . $prod['voorraad'] . ' over)' : '') . '.', 'danger');
            } elseif ($prod['alleen_baby'] && !$pakket['aantal_babys'] && !isset($_POST['toch_toevoegen'])) {
                // Dag 5: babyproduct (luiers, babyvoeding) bij een gezin zonder baby; alleen toevoegen als de medewerker dat bewust bevestigt
                $pdo->rollBack();
                melding($prod['naam'] . ' is alleen voor gezinnen met een baby en dit gezin heeft geen baby. '
                        . 'Kies een ander product, of vink "Toch toevoegen" aan als je zeker weet dat het mag.', 'danger');
            } elseif ($conflict && !isset($_POST['toch_toevoegen'])) {
                // Dag 3: product past niet bij de wensen van de klant; alleen toevoegen als de medewerker dat bewust bevestigt
                $pdo->rollBack();
                melding($prod['naam'] . ' past niet bij de wens(en) van de klant: ' . implode(', ', $conflict)
                        . '. Kies een ander product, of vink "Toch toevoegen" aan als je zeker weet dat het mag.', 'danger');
            } else {
                $pdo->prepare('INSERT INTO pakket_product (pakket_id, product_id, aantal) VALUES (?, ?, ?)
                               ON DUPLICATE KEY UPDATE aantal = aantal + VALUES(aantal)')->execute([$id, $product_id, $aantal]);
                $pdo->prepare('UPDATE product SET voorraad = voorraad - ? WHERE id = ?')->execute([$aantal, $product_id]);
                $pdo->prepare("UPDATE pakket SET status = 'in_samenstelling' WHERE id = ?")->execute([$id]);
                $pdo->commit();
                melding($aantal . ' x ' . $prod['naam'] . ' toegevoegd.');
            }
        }
    } elseif ($actie === 'verwijderen') {
        $product_id = (int)($_POST['product_id'] ?? 0);
        $pdo->beginTransaction();
        $stmt = $pdo->prepare('SELECT aantal FROM pakket_product WHERE pakket_id = ? AND product_id = ? FOR UPDATE');
        $stmt->execute([$id, $product_id]);
        $aantal = (int)$stmt->fetchColumn();
        if ($aantal) {
            $pdo->prepare('DELETE FROM pakket_product WHERE pakket_id = ? AND product_id = ?')->execute([$id, $product_id]);
            $pdo->prepare('UPDATE product SET voorraad = voorraad + ? WHERE id = ?')->execute([$aantal, $product_id]);
            $pdo->prepare("UPDATE pakket SET status = 'in_samenstelling' WHERE id = ?")->execute([$id]);
        }
        $pdo->commit();
        melding('Product uit het pakket gehaald en teruggezet in de voorraad.');
    } elseif ($actie === 'gereed') {
        $stmt = $pdo->prepare('SELECT is_compleet FROM v_pakket_compleetheid WHERE pakket_id = ?');
        $stmt->execute([$id]);
        if ($stmt->fetchColumn()) {
            $pdo->prepare("UPDATE pakket SET status = 'gereed' WHERE id = ?")->execute([$id]);
            melding('Pakket is compleet en gereed voor uitgifte.');
        } else {
            melding('Het pakket is nog niet compleet: uit iedere categorie moet minstens één product aanwezig zijn.', 'danger');
        }
    }
    doorsturen('pakket.php?id=' . $id);
}

// Inhoud per categorie, ook lege categorieën (eis 8)
// Dag 3: per product ook of het botst met een wens van de klant
$stmt = db()->prepare(
    'SELECT c.id AS categorie_id, c.naam AS categorie, p.id AS product_id, p.naam, p.eenheid, pp.aantal, ' . (baby_check_aan() ? 'p.alleen_baby' : '0') . ' AS alleen_baby,
            (SELECT GROUP_CONCAT(w.naam SEPARATOR ", ") FROM product_niet_geschikt png
               JOIN klant_wens kw ON kw.wens_id = png.wens_id AND kw.klant_id = ?
               JOIN wens w ON w.id = png.wens_id
              WHERE png.product_id = p.id) AS conflict
     FROM categorie c
     LEFT JOIN (pakket_product pp JOIN product p ON p.id = pp.product_id)
            ON p.categorie_id = c.id AND pp.pakket_id = ?
     ORDER BY c.id, p.naam'
);
$stmt->execute([$pakket['klant_id'], $id]);
$per_categorie = [];
foreach ($stmt->fetchAll() as $r) {
    $per_categorie[$r['categorie_id']]['naam'] = $r['categorie'];
    $per_categorie[$r['categorie_id']]['producten'] ??= [];
    if ($r['product_id']) {
        // Dag 5: een babyproduct bij een gezin zonder baby krijgt dezelfde gele waarschuwing als een wens
        if ($r['alleen_baby'] && !$pakket['aantal_babys']) $r['conflict'] = trim($r['conflict'] . ', gezin zonder baby', ', ');
        if ($r['alleen_baby']) $babyproduct_aanwezig = true;
        $per_categorie[$r['categorie_id']]['producten'][] = $r;
    }
}
// Dag 5: bij een gezin met een baby hoort een babyproduct in het pakket
$baby_ontbreekt = baby_check_aan() && $pakket['aantal_babys'] > 0 && empty($babyproduct_aanwezig);
$ontbrekend = array_filter($per_categorie, fn($c) => !$c['producten']);
$compleet = !$ontbrekend;

$stmt = db()->prepare('SELECT w.naam, kw.toelichting FROM klant_wens kw JOIN wens w ON w.id = kw.wens_id WHERE kw.klant_id = ?');
$stmt->execute([$pakket['klant_id']]);
$wensen = $stmt->fetchAll();

// Dag 3: producten met de eerstvolgende houdbaarheidsdatum (THT) uit de leveringen,
// en of het product past bij de wensen van deze klant. Binnen een categorie staat wat het eerst over datum gaat bovenaan.
$stmt = db()->prepare(
    'SELECT p.id, p.naam, p.voorraad, c.naam AS categorie, ' . (baby_check_aan() ? 'p.alleen_baby' : '0') . ' AS alleen_baby,
            (SELECT MIN(lv.houdbaar_tot) FROM levering lv WHERE lv.product_id = p.id AND lv.houdbaar_tot >= CURDATE()) AS tht,
            (SELECT GROUP_CONCAT(w.naam SEPARATOR ", ") FROM product_niet_geschikt png
               JOIN klant_wens kw ON kw.wens_id = png.wens_id AND kw.klant_id = ?
               JOIN wens w ON w.id = png.wens_id
              WHERE png.product_id = p.id) AS conflict
     FROM product p JOIN categorie c ON c.id = p.categorie_id
     WHERE p.actief = 1 AND p.voorraad > 0
     ORDER BY c.id, conflict IS NOT NULL, tht IS NULL, tht, p.naam'
);
$stmt->execute([$pakket['klant_id']]);
$producten = $stmt->fetchAll();
// Dag 5: babyproducten bij een gezin zonder baby krijgen een waarschuwing en staan onderaan in hun categorie
foreach ($producten as &$p) {
    if ($p['alleen_baby'] && !$pakket['aantal_babys']) $p['conflict'] = trim($p['conflict'] . ', gezin zonder baby', ', ');
}
unset($p);
$volgorde = array_flip(array_values(array_unique(array_column($producten, 'categorie'))));
usort($producten, fn($a, $b) => [$volgorde[$a['categorie']], (bool)$a['conflict']] <=> [$volgorde[$b['categorie']], (bool)$b['conflict']]); // stabiel: THT-volgorde blijft
$binnenkort = date('Y-m-d', strtotime('+7 days'));
$over_datum = tel_over_datum(); // Dag 4: waarschuwing als er nog producten over datum in de voorraad staan

$paginatitel = 'Pakket ' . $pakket['pakketnummer'];
require __DIR__ . '/includes/header.php';
?>
<a href="pakketten.php?week=<?= week_waarde($pakket['samenstel_datum']) ?>" class="small">&larr; Terug naar pakketten</a>
<div class="d-flex justify-content-between align-items-center my-2 flex-wrap gap-2">
    <h1 class="h3 mb-0">Pakket <?= e($pakket['pakketnummer']) ?></h1>
    <div>
        <a class="btn btn-sm btn-outline-secondary me-2" href="pakket_print.php?id=<?= $id ?>" target="_blank">Paklijst en sticker afdrukken</a>
        <?php if ($compleet): ?><span class="badge bg-success fs-6">Compleet</span>
        <?php else: ?><span class="badge bg-danger fs-6">Niet compleet: <?= count($ontbrekend) ?> categorie(ën) ontbreken</span><?php endif; ?>
        <span class="badge bg-secondary fs-6"><?= e(str_replace('_', ' ', $pakket['status'])) ?></span>
    </div>
</div>

<?php if ($over_datum): ?>
    <div class="alert alert-warning py-2">Let op: er <?= $over_datum === 1 ? 'staat 1 levering' : 'staan ' . $over_datum . ' leveringen' ?> over datum nog in de voorraad. <a href="houdbaarheid.php">Haal die eerst uit de voorraad</a>, zodat je geen product over datum in een pakket doet.</div>
<?php endif; ?>

<div class="row g-4">
    <div class="col-lg-4">
        <div class="card card-body bg-white mb-3">
            <h2 class="h6 text-muted">Klant</h2>
            <p class="mb-1 fw-bold"><?= e($pakket['gezinsnaam']) ?></p>
            <p class="mb-1 small"><?= (int)$pakket['aantal_volwassenen'] ?> volwassene(n), <?= (int)$pakket['aantal_kinderen'] ?> kind(eren), <?= (int)$pakket['aantal_babys'] ?> baby('s)</p>
            <p class="mb-1 small">Samenstellen: <?= datum_nl($pakket['samenstel_datum']) ?> &middot; Uitgifte: <?= datum_nl($pakket['uitgifte_datum']) ?></p>
            <?php if ($baby_ontbreekt): ?>
                <div class="alert alert-info small mb-0 mt-2"><strong>Dit gezin heeft een baby.</strong> Er zit nog geen babyproduct (luiers of babyvoeding) in het pakket.</div>
            <?php endif; ?>
            <?php if ($wensen): ?>
                <div class="alert alert-warning small mb-0 mt-2"><strong>Let op, wensen:</strong>
                    <ul class="mb-0"><?php foreach ($wensen as $w): ?><li><?= e($w['naam']) ?><?= $w['toelichting'] ? ': ' . e($w['toelichting']) : '' ?></li><?php endforeach; ?></ul>
                </div>
            <?php endif; ?>
        </div>
        <?php if ($bewerkbaar): ?>
        <form method="post" class="card card-body bg-white mb-3">
            <?= csrf_veld() ?><input type="hidden" name="actie" value="toevoegen">
            <h2 class="h6">Product toevoegen</h2>
            <select class="form-select mb-2" name="product_id" required>
                <option value="">Kies...</option>
                <?php $huidige_cat = null; foreach ($producten as $p): ?>
                    <?php if ($p['categorie'] !== $huidige_cat): ?><?= $huidige_cat !== null ? '</optgroup>' : '' ?><optgroup label="<?= e($p['categorie']) ?>"><?php $huidige_cat = $p['categorie']; endif; ?>
                    <option value="<?= $p['id'] ?>" <?= $p['conflict'] ? 'class="text-danger"' : '' ?>><?= $p['conflict'] ? '⚠ ' : '' ?><?= e($p['naam']) ?> (voorraad <?= (int)$p['voorraad'] ?><?= $p['tht'] ? ', THT ' . datum_nl($p['tht']) . ($p['tht'] <= $binnenkort ? ' - bijna over datum!' : '') : '' ?>)<?= $p['conflict'] ? ' - niet voor: ' . e($p['conflict']) : '' ?></option>
                <?php endforeach; ?><?= $huidige_cat !== null ? '</optgroup>' : '' ?>
            </select>
            <div class="input-group">
                <input class="form-control" type="number" name="aantal" min="1" value="1" required>
                <button class="btn btn-vb">Toevoegen</button>
            </div>
            <div class="form-check mt-2">
                <input class="form-check-input" type="checkbox" name="toch_toevoegen" id="toch">
                <label class="form-check-label small" for="toch">Toch toevoegen als het product niet past bij een wens of bij het gezin (⚠)</label>
            </div>
            <div class="form-text">Binnen elke categorie staat bovenaan wat het eerst over datum gaat (THT).</div>
        </form>
        <form method="post">
            <?= csrf_veld() ?><input type="hidden" name="actie" value="gereed">
            <button class="btn btn-success w-100" <?= $compleet && $pakket['status'] === 'in_samenstelling' ? '' : 'disabled' ?>>Pakket gereed melden</button>
            <?php if (!$compleet): ?><div class="form-text">Kan pas als uit iedere categorie een product aanwezig is.</div><?php endif; ?>
        </form>
        <?php endif; ?>
    </div>
    <div class="col-lg-8">
        <!-- Dag 3 (ontwerp): in één oogopslag welke categorieën al in het pakket zitten -->
        <div class="cat-raster">
            <?php foreach ($per_categorie as $c): $aantal = count($c['producten']); ?>
                <div class="cat <?= $aantal ? 'cat-ok' : 'cat-mist' ?>"><?= e($c['naam']) ?><small><?= $aantal ? $aantal . ' product' . ($aantal > 1 ? 'en' : '') : 'ontbreekt nog' ?></small></div>
            <?php endforeach; ?>
        </div>
        <div class="table-responsive"><!-- Dag 4: op een telefoon schuift alleen de tabel, niet de hele pagina -->
        <table class="table bg-white">
            <thead><tr><th>Categorie</th><th>Product</th><th>Aantal</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($per_categorie as $c): ?>
                <?php if (!$c['producten']): ?>
                    <tr class="table-danger"><td><?= e($c['naam']) ?></td><td colspan="3" class="fst-italic">ontbreekt</td></tr>
                <?php else: foreach ($c['producten'] as $i => $p): ?>
                    <tr class="<?= $p['conflict'] ? 'table-warning' : 'table-success' ?>">
                        <td><?= $i === 0 ? e($c['naam']) : '' ?></td>
                        <td><?= e($p['naam']) ?><?= $p['conflict'] ? ' <span class="badge bg-warning text-dark">⚠ niet voor: ' . e($p['conflict']) . '</span>' : '' ?></td>
                        <td><?= (int)$p['aantal'] ?> <?= e($p['eenheid']) ?></td>
                        <td class="text-end">
                            <?php if ($bewerkbaar): ?>
                            <form method="post" class="d-inline"><?= csrf_veld() ?><input type="hidden" name="actie" value="verwijderen">
                                <button class="btn btn-sm btn-outline-danger" name="product_id" value="<?= $p['product_id'] ?>">Verwijderen</button></form>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; endif; ?>
            <?php endforeach; ?>
            </tbody>
        </table>
        </div>
    </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
