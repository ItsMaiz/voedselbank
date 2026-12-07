<?php
// Eis 1: leveranciers beheren (overzicht + verwijderen)
require_once __DIR__ . '/includes/auth.php';
$g = vereis_rol([ROL_MANAGEMENT]);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['verwijder_id'])) {
    controleer_csrf();
    $id = (int)$_POST['verwijder_id'];
    try {
        db()->prepare('DELETE FROM leverancier WHERE id = ?')->execute([$id]);
        melding('Leverancier verwijderd.');
    } catch (PDOException $ex) {
        db()->prepare('UPDATE leverancier SET actief = 0 WHERE id = ?')->execute([$id]);
        melding('Deze leverancier heeft al leveringen gedaan en is daarom op inactief gezet in plaats van verwijderd.', 'warning');
    }
    doorsturen('leveranciers.php');
}

$zoek = trim($_GET['zoek'] ?? '');
$stmt = db()->prepare('SELECT l.*, (SELECT COUNT(*) FROM levering lv WHERE lv.leverancier_id = l.id) AS aantal_leveringen
                       FROM leverancier l WHERE l.bedrijfsnaam LIKE ? OR l.plaats LIKE ?
                       ORDER BY l.actief DESC, l.bedrijfsnaam');
$stmt->execute(['%' . $zoek . '%', '%' . $zoek . '%']);
$leveranciers = $stmt->fetchAll();

$paginatitel = 'Leveranciers';
require __DIR__ . '/includes/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h3 mb-0">Leveranciers</h1>
    <a class="btn btn-vb" href="leverancier_form.php">+ Nieuwe leverancier</a>
</div>
<form class="row g-2 mb-3" method="get">
    <div class="col-md-10"><input class="form-control" name="zoek" placeholder="Zoek op naam of plaats" value="<?= e($zoek) ?>"></div>
    <div class="col-md-2"><button class="btn btn-outline-secondary w-100">Zoeken</button></div>
</form>
<table class="table table-striped table-hover bg-white">
    <thead><tr><th>Bedrijfsnaam</th><th>Soort</th><th>Plaats</th><th>Contactpersoon</th><th>Telefoon</th><th>Leveringen</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($leveranciers as $l): ?>
        <tr class="<?= $l['actief'] ? '' : 'text-muted' ?>">
            <td><?= e($l['bedrijfsnaam']) ?><?= $l['actief'] ? '' : ' <span class="badge bg-secondary">inactief</span>' ?></td>
            <td><?= e($l['soort']) ?></td>
            <td><?= e($l['plaats']) ?></td>
            <td><?= e($l['contactpersoon']) ?></td>
            <td><?= e($l['telefoon']) ?></td>
            <td><?= (int)$l['aantal_leveringen'] ?></td>
            <td class="text-end text-nowrap">
                <a class="btn btn-sm btn-outline-primary" href="leverancier_form.php?id=<?= $l['id'] ?>">Wijzigen</a>
                <form method="post" class="d-inline" onsubmit="return confirm('Leverancier verwijderen?');">
                    <?= csrf_veld() ?>
                    <button class="btn btn-sm btn-outline-danger" name="verwijder_id" value="<?= $l['id'] ?>">Verwijderen</button>
                </form>
            </td>
        </tr>
    <?php endforeach; ?>
    <?php if (!$leveranciers): ?><tr><td colspan="7" class="text-center text-muted">Geen leveranciers gevonden.</td></tr><?php endif; ?>
    </tbody>
</table>
<?php require __DIR__ . '/includes/footer.php'; ?>
