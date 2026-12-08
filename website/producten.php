<?php
// Eis 1: producten beheren (overzicht + verwijderen)
require_once __DIR__ . '/includes/auth.php';
$g = vereis_rol([ROL_MANAGEMENT]);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['verwijder_id'])) {
    controleer_csrf();
    $id = (int)$_POST['verwijder_id'];
    try {
        db()->prepare('DELETE FROM product WHERE id = ?')->execute([$id]);
        melding('Product verwijderd.');
    } catch (PDOException $ex) {
        // Product komt voor in leveringen of pakketten: niet weggooien, maar op inactief zetten
        db()->prepare('UPDATE product SET actief = 0 WHERE id = ?')->execute([$id]);
        melding('Dit product zit in leveringen of pakketten en is daarom op inactief gezet in plaats van verwijderd.', 'warning');
    }
    doorsturen('producten.php');
}

$zoek = trim($_GET['zoek'] ?? '');
$categorie = (int)($_GET['categorie'] ?? 0);
$sql = 'SELECT p.*, c.naam AS categorie,
               GROUP_CONCAT(l.bedrijfsnaam ORDER BY l.bedrijfsnaam SEPARATOR ", ") AS leveranciers
        FROM product p
        JOIN categorie c ON c.id = p.categorie_id
        LEFT JOIN product_leverancier pl ON pl.product_id = p.id
        LEFT JOIN leverancier l ON l.id = pl.leverancier_id
        WHERE p.naam LIKE ?';
$params = ['%' . $zoek . '%'];
if ($categorie) {
    $sql .= ' AND p.categorie_id = ?';
    $params[] = $categorie;
}
$sql .= ' GROUP BY p.id ORDER BY p.actief DESC, c.id, p.naam';
$stmt = db()->prepare($sql);
$stmt->execute($params);
$producten = $stmt->fetchAll();
$categorieen = db()->query('SELECT * FROM categorie ORDER BY id')->fetchAll();

$paginatitel = 'Producten';
require __DIR__ . '/includes/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h3 mb-0">Producten</h1>
    <a class="btn btn-vb" href="product_form.php">+ Nieuw product</a>
</div>
<form class="row g-2 mb-3" method="get">
    <div class="col-md-5"><input class="form-control" name="zoek" placeholder="Zoek op naam" value="<?= e($zoek) ?>"></div>
    <div class="col-md-5">
        <select class="form-select" name="categorie">
            <option value="0">Alle categorieën</option>
            <?php foreach ($categorieen as $c): ?>
                <option value="<?= $c['id'] ?>" <?= $c['id'] == $categorie ? 'selected' : '' ?>><?= e($c['naam']) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="col-md-2"><button class="btn btn-outline-secondary w-100">Filter</button></div>
</form>
<table class="table table-striped table-hover bg-white">
    <thead><tr><th>Naam</th><th>Categorie</th><th>Eenheid</th><th>Porties</th><th>Voorraad</th><th>Leverancier(s)</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($producten as $p): ?>
        <tr class="<?= $p['actief'] ? '' : 'text-muted' ?>">
            <td><?= e($p['naam']) ?><?= $p['actief'] ? '' : ' <span class="badge bg-secondary">inactief</span>' ?></td>
            <td><?= e($p['categorie']) ?></td>
            <td><?= e($p['eenheid']) ?></td>
            <td><?= e(rtrim(rtrim($p['porties_per_eenheid'], '0'), '.')) ?></td>
            <td><?= (int)$p['voorraad'] ?></td>
            <td class="small"><?= e($p['leveranciers'] ?? '-') ?></td>
            <td class="text-end text-nowrap">
                <a class="btn btn-sm btn-outline-primary" href="product_form.php?id=<?= $p['id'] ?>">Wijzigen</a>
                <form method="post" class="d-inline" onsubmit="return confirm('Product verwijderen?');">
                    <?= csrf_veld() ?>
                    <button class="btn btn-sm btn-outline-danger" name="verwijder_id" value="<?= $p['id'] ?>">Verwijderen</button>
                </form>
            </td>
        </tr>
    <?php endforeach; ?>
    <?php if (!$producten): ?><tr><td colspan="7" class="text-center text-muted">Geen producten gevonden.</td></tr><?php endif; ?>
    </tbody>
</table>
<?php require __DIR__ . '/includes/footer.php'; ?>
