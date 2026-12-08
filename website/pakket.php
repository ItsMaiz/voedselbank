<?php
// Eis 6: producten aan een pakket toevoegen of verwijderen
// Eis 8: controle of het pakket compleet is (uit iedere categorie een product)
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
            $stmt = $pdo->prepare('SELECT naam, voorraad FROM product WHERE id = ? AND actief = 1 FOR UPDATE');
            $stmt->execute([$product_id]);
            $prod = $stmt->fetch();
            if (!$prod || $prod['voorraad'] < $aantal) {
                $pdo->rollBack();
                melding('Niet genoeg voorraad' . ($prod ? ' (nog ' . $prod['voorraad'] . ' over)' : '') . '.', 'danger');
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
$stmt = db()->prepare(
    'SELECT c.id AS categorie_id, c.naam AS categorie, p.id AS product_id, p.naam, p.eenheid, pp.aantal
     FROM categorie c
     LEFT JOIN (pakket_product pp JOIN product p ON p.id = pp.product_id)
            ON p.categorie_id = c.id AND pp.pakket_id = ?
     ORDER BY c.id, p.naam'
);
$stmt->execute([$id]);
$per_categorie = [];
foreach ($stmt->fetchAll() as $r) {
    $per_categorie[$r['categorie_id']]['naam'] = $r['categorie'];
    $per_categorie[$r['categorie_id']]['producten'] ??= [];
    if ($r['product_id']) $per_categorie[$r['categorie_id']]['producten'][] = $r;
}
$ontbrekend = array_filter($per_categorie, fn($c) => !$c['producten']);
$compleet = !$ontbrekend;

$stmt = db()->prepare('SELECT w.naam, kw.toelichting FROM klant_wens kw JOIN wens w ON w.id = kw.wens_id WHERE kw.klant_id = ?');
$stmt->execute([$pakket['klant_id']]);
$wensen = $stmt->fetchAll();

$producten = db()->query('SELECT p.id, p.naam, p.voorraad, c.naam AS categorie FROM product p JOIN categorie c ON c.id = p.categorie_id
                          WHERE p.actief = 1 AND p.voorraad > 0 ORDER BY c.id, p.naam')->fetchAll();

$paginatitel = 'Pakket ' . $pakket['pakketnummer'];
require __DIR__ . '/includes/header.php';
?>
<a href="pakketten.php?week=<?= week_waarde($pakket['samenstel_datum']) ?>" class="small">&larr; Terug naar pakketten</a>
<div class="d-flex justify-content-between align-items-center my-2 flex-wrap gap-2">
    <h1 class="h3 mb-0">Pakket <?= e($pakket['pakketnummer']) ?></h1>
    <div>
        <?php if ($compleet): ?><span class="badge bg-success fs-6">Compleet</span>
        <?php else: ?><span class="badge bg-danger fs-6">Niet compleet: <?= count($ontbrekend) ?> categorie(ën) ontbreken</span><?php endif; ?>
        <span class="badge bg-secondary fs-6"><?= e(str_replace('_', ' ', $pakket['status'])) ?></span>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-4">
        <div class="card card-body bg-white mb-3">
            <h2 class="h6 text-muted">Klant</h2>
            <p class="mb-1 fw-bold"><?= e($pakket['gezinsnaam']) ?></p>
            <p class="mb-1 small"><?= (int)$pakket['aantal_volwassenen'] ?> volwassene(n), <?= (int)$pakket['aantal_kinderen'] ?> kind(eren), <?= (int)$pakket['aantal_babys'] ?> baby('s)</p>
            <p class="mb-1 small">Samenstellen: <?= datum_nl($pakket['samenstel_datum']) ?> &middot; Uitgifte: <?= datum_nl($pakket['uitgifte_datum']) ?></p>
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
                    <option value="<?= $p['id'] ?>"><?= e($p['naam']) ?> (voorraad <?= (int)$p['voorraad'] ?>)</option>
                <?php endforeach; ?><?= $huidige_cat !== null ? '</optgroup>' : '' ?>
            </select>
            <div class="input-group">
                <input class="form-control" type="number" name="aantal" min="1" value="1" required>
                <button class="btn btn-vb">Toevoegen</button>
            </div>
        </form>
        <form method="post">
            <?= csrf_veld() ?><input type="hidden" name="actie" value="gereed">
            <button class="btn btn-success w-100" <?= $compleet && $pakket['status'] === 'in_samenstelling' ? '' : 'disabled' ?>>Pakket gereed melden</button>
            <?php if (!$compleet): ?><div class="form-text">Kan pas als uit iedere categorie een product aanwezig is.</div><?php endif; ?>
        </form>
        <?php endif; ?>
    </div>
    <div class="col-lg-8">
        <table class="table bg-white">
            <thead><tr><th>Categorie</th><th>Product</th><th>Aantal</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($per_categorie as $c): ?>
                <?php if (!$c['producten']): ?>
                    <tr class="table-danger"><td><?= e($c['naam']) ?></td><td colspan="3" class="fst-italic">ontbreekt</td></tr>
                <?php else: foreach ($c['producten'] as $i => $p): ?>
                    <tr class="table-success">
                        <td><?= $i === 0 ? e($c['naam']) : '' ?></td>
                        <td><?= e($p['naam']) ?></td>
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
<?php require __DIR__ . '/includes/footer.php'; ?>
