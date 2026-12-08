<?php
// Eis 1: product toevoegen of wijzigen
require_once __DIR__ . '/includes/auth.php';
$g = vereis_rol([ROL_MANAGEMENT]);

$id = (int)($_GET['id'] ?? 0);
$product = ['naam' => '', 'ean' => '', 'categorie_id' => '', 'eenheid' => 'stuk', 'porties_per_eenheid' => 1, 'voorraad' => 0, 'actief' => 1];
$gekozen_leveranciers = [];

if ($id) {
    $stmt = db()->prepare('SELECT * FROM product WHERE id = ?');
    $stmt->execute([$id]);
    $product = $stmt->fetch();
    if (!$product) doorsturen('producten.php');
    $stmt = db()->prepare('SELECT leverancier_id FROM product_leverancier WHERE product_id = ?');
    $stmt->execute([$id]);
    $gekozen_leveranciers = array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
}

$fouten = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    controleer_csrf();
    $product = [
        'naam'                => trim($_POST['naam'] ?? ''),
        'ean'                 => trim($_POST['ean'] ?? ''),
        'categorie_id'        => (int)($_POST['categorie_id'] ?? 0),
        'eenheid'             => trim($_POST['eenheid'] ?? ''),
        'porties_per_eenheid' => str_replace(',', '.', $_POST['porties_per_eenheid'] ?? ''),
        'voorraad'            => $_POST['voorraad'] ?? '',
        'actief'              => isset($_POST['actief']) ? 1 : 0,
    ];
    $gekozen_leveranciers = array_map('intval', $_POST['leveranciers'] ?? []);

    if ($product['naam'] === '') $fouten[] = 'Vul een productnaam in.';
    if ($product['ean'] !== '' && !preg_match('/^\d{8,13}$/', $product['ean'])) $fouten[] = 'EAN-code moet uit 8 tot 13 cijfers bestaan.';
    if (!$product['categorie_id']) $fouten[] = 'Kies een categorie.';
    if ($product['eenheid'] === '') $fouten[] = 'Vul een eenheid in.';
    if (!is_numeric($product['porties_per_eenheid']) || $product['porties_per_eenheid'] <= 0) $fouten[] = 'Aantal porties moet groter dan 0 zijn.';
    if (filter_var($product['voorraad'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]) === false) $fouten[] = 'Voorraad moet een heel getal van 0 of meer zijn.';
    if (!$gekozen_leveranciers) $fouten[] = 'Kies minstens één leverancier.';

    if (!$fouten) {
        $pdo = db();
        $pdo->beginTransaction();
        try {
            $waarden = [$product['naam'], $product['ean'] ?: null, $product['categorie_id'], $product['eenheid'],
                        $product['porties_per_eenheid'], (int)$product['voorraad'], $product['actief']];
            if ($id) {
                $pdo->prepare('UPDATE product SET naam=?, ean=?, categorie_id=?, eenheid=?, porties_per_eenheid=?, voorraad=?, actief=? WHERE id=?')
                    ->execute([...$waarden, $id]);
                $pdo->prepare('DELETE FROM product_leverancier WHERE product_id = ?')->execute([$id]);
            } else {
                $pdo->prepare('INSERT INTO product (naam, ean, categorie_id, eenheid, porties_per_eenheid, voorraad, actief) VALUES (?,?,?,?,?,?,?)')
                    ->execute($waarden);
                $id = (int)$pdo->lastInsertId();
            }
            $koppel = $pdo->prepare('INSERT INTO product_leverancier (product_id, leverancier_id) VALUES (?, ?)');
            foreach (array_unique($gekozen_leveranciers) as $lid) {
                $koppel->execute([$id, $lid]);
            }
            $pdo->commit();
            melding('Product opgeslagen.');
            doorsturen('producten.php');
        } catch (PDOException $ex) {
            $pdo->rollBack();
            $fouten[] = $ex->getCode() == 23000 ? 'Deze EAN-code bestaat al.' : 'Opslaan is mislukt.';
        }
    }
}

$categorieen = db()->query('SELECT * FROM categorie ORDER BY id')->fetchAll();
$leveranciers = db()->query('SELECT id, bedrijfsnaam FROM leverancier WHERE actief = 1 ORDER BY bedrijfsnaam')->fetchAll();

$paginatitel = $id ? 'Product wijzigen' : 'Nieuw product';
require __DIR__ . '/includes/header.php';
?>
<h1 class="h3 mb-3"><?= e($paginatitel) ?></h1>
<?php if ($fouten): ?><div class="alert alert-danger"><ul class="mb-0"><?php foreach ($fouten as $f): ?><li><?= e($f) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
<form method="post" class="card card-body bg-white" style="max-width: 720px">
    <?= csrf_veld() ?>
    <div class="row g-3">
        <div class="col-md-8"><label class="form-label">Productnaam *</label><input class="form-control" name="naam" value="<?= e($product['naam']) ?>" required></div>
        <div class="col-md-4"><label class="form-label">EAN-code</label><input class="form-control" name="ean" value="<?= e($product['ean']) ?>"></div>
        <div class="col-md-6"><label class="form-label">Categorie *</label>
            <select class="form-select" name="categorie_id" required>
                <option value="">Kies...</option>
                <?php foreach ($categorieen as $c): ?>
                    <option value="<?= $c['id'] ?>" <?= $c['id'] == $product['categorie_id'] ? 'selected' : '' ?>><?= e($c['naam']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-6"><label class="form-label">Eenheid *</label><input class="form-control" name="eenheid" value="<?= e($product['eenheid']) ?>" placeholder="pak, blik, kg..." required></div>
        <div class="col-md-6"><label class="form-label">Porties per eenheid (volwassene) *</label><input class="form-control" type="number" step="0.01" min="0.01" name="porties_per_eenheid" value="<?= e($product['porties_per_eenheid']) ?>" required></div>
        <div class="col-md-6"><label class="form-label">Voorraad *</label><input class="form-control" type="number" min="0" name="voorraad" value="<?= e($product['voorraad']) ?>" required></div>
        <div class="col-12"><label class="form-label">Leverancier(s) *</label>
            <select class="form-select" name="leveranciers[]" multiple size="6">
                <?php foreach ($leveranciers as $l): ?>
                    <option value="<?= $l['id'] ?>" <?= in_array((int)$l['id'], $gekozen_leveranciers, true) ? 'selected' : '' ?>><?= e($l['bedrijfsnaam']) ?></option>
                <?php endforeach; ?>
            </select>
            <div class="form-text">Houd Ctrl ingedrukt om meerdere leveranciers te kiezen.</div>
        </div>
        <div class="col-12 form-check ms-2"><input class="form-check-input" type="checkbox" name="actief" id="actief" <?= $product['actief'] ? 'checked' : '' ?>><label class="form-check-label" for="actief">Actief</label></div>
    </div>
    <div class="mt-3"><button class="btn btn-vb">Opslaan</button> <a class="btn btn-link" href="producten.php">Annuleren</a></div>
</form>
<?php require __DIR__ . '/includes/footer.php'; ?>
