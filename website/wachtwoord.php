<?php
// Iedere gebruiker kan zijn eigen wachtwoord wijzigen (eis 14)
require_once __DIR__ . '/includes/auth.php';
$g = vereis_rol(ALLE_ROLLEN);

$fout = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    controleer_csrf();
    $stmt = db()->prepare('SELECT wachtwoord_hash FROM gebruiker WHERE id = ?');
    $stmt->execute([$g['id']]);
    if (!password_verify($_POST['huidig'] ?? '', $stmt->fetchColumn())) {
        $fout = 'Je huidige wachtwoord is niet juist.';
    } elseif ($f = controleer_wachtwoord($_POST['nieuw'] ?? '', $_POST['nieuw2'] ?? '')) {
        $fout = $f;
    } else {
        db()->prepare('UPDATE gebruiker SET wachtwoord_hash = ? WHERE id = ?')->execute([password_hash($_POST['nieuw'], PASSWORD_DEFAULT), $g['id']]);
        melding('Je wachtwoord is gewijzigd.');
        doorsturen('index.php');
    }
}

$paginatitel = 'Wachtwoord wijzigen';
require __DIR__ . '/includes/header.php';
?>
<h1 class="h3 mb-3">Wachtwoord wijzigen</h1>
<?php if ($fout): ?><div class="alert alert-danger"><?= e($fout) ?></div><?php endif; ?>
<form method="post" class="card card-body bg-white" style="max-width: 420px">
    <?= csrf_veld() ?>
    <div class="mb-3"><label class="form-label">Huidig wachtwoord</label><input class="form-control" type="password" name="huidig" required autocomplete="current-password"></div>
    <div class="mb-3"><label class="form-label">Nieuw wachtwoord</label><input class="form-control" type="password" name="nieuw" required autocomplete="new-password"></div>
    <div class="mb-3"><label class="form-label">Herhaal nieuw wachtwoord</label><input class="form-control" type="password" name="nieuw2" required autocomplete="new-password"></div>
    <div class="form-text mb-3">Minimaal 8 tekens, met minstens één letter en één cijfer.</div>
    <button class="btn btn-vb">Wijzigen</button>
</form>
<?php require __DIR__ . '/includes/footer.php'; ?>
