<?php
// Gebruikersbeheer (eis 13): management maakt accounts aan en geeft ze een rol
require_once __DIR__ . '/includes/auth.php';
$g = vereis_rol([ROL_MANAGEMENT]);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['actief_id'])) {
    controleer_csrf();
    $id = (int)$_POST['actief_id'];
    if ($id === $g['id']) {
        melding('Je kunt je eigen account niet op inactief zetten.', 'danger');
    } else {
        db()->prepare('UPDATE gebruiker SET actief = 1 - actief WHERE id = ?')->execute([$id]);
        melding('Status van de gebruiker aangepast.');
    }
    doorsturen('gebruikers.php');
}

$gebruikers = db()->query('SELECT g.id, g.voornaam, g.achternaam, g.email, g.actief, g.laatst_ingelogd, r.naam AS rol
                           FROM gebruiker g JOIN rol r ON r.id = g.rol_id
                           ORDER BY g.actief DESC, r.id, g.voornaam')->fetchAll();

$paginatitel = 'Gebruikers';
require __DIR__ . '/includes/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h3 mb-0">Gebruikers</h1>
    <a class="btn btn-vb" href="gebruiker_form.php">+ Nieuwe gebruiker</a>
</div>
<table class="table table-striped bg-white align-middle">
    <thead><tr><th>Naam</th><th>E-mail</th><th>Rol</th><th>Laatst ingelogd</th><th>Status</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($gebruikers as $u): ?>
        <tr class="<?= $u['actief'] ? '' : 'text-muted' ?>">
            <td><?= e($u['voornaam'] . ' ' . $u['achternaam']) ?></td>
            <td><?= e($u['email']) ?></td>
            <td><?= e($u['rol']) ?></td>
            <td><?= $u['laatst_ingelogd'] ? date('d-m-Y H:i', strtotime($u['laatst_ingelogd'])) : '-' ?></td>
            <td><?= $u['actief'] ? '<span class="badge bg-success">actief</span>' : '<span class="badge bg-secondary">inactief</span>' ?></td>
            <td class="text-end text-nowrap">
                <a class="btn btn-sm btn-outline-primary" href="gebruiker_form.php?id=<?= $u['id'] ?>">Wijzigen</a>
                <?php if ($u['id'] != $g['id']): ?>
                <form method="post" class="d-inline"><?= csrf_veld() ?>
                    <button class="btn btn-sm btn-outline-secondary" name="actief_id" value="<?= $u['id'] ?>"><?= $u['actief'] ? 'Inactief maken' : 'Activeren' ?></button>
                </form>
                <?php endif; ?>
            </td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
<p class="small text-muted">Gebruikers worden niet verwijderd maar op inactief gezet, zodat de geschiedenis (leveringen, pakketten, planning) klopt. Een inactieve gebruiker kan niet meer inloggen.</p>
<?php require __DIR__ . '/includes/footer.php'; ?>
