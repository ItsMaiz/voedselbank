<?php
require_once __DIR__ . '/includes/auth.php';

if (ingelogde_gebruiker()) {
    doorsturen('index.php');
}

$fout = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    controleer_csrf();
    $email = trim($_POST['email'] ?? '');
    $wachtwoord = $_POST['wachtwoord'] ?? '';

    $stmt = db()->prepare(
        'SELECT g.id, g.voornaam, g.achternaam, g.wachtwoord_hash, r.naam AS rol
         FROM gebruiker g JOIN rol r ON r.id = g.rol_id
         WHERE g.email = ? AND g.actief = 1'
    );
    $stmt->execute([$email]);
    $gebruiker = $stmt->fetch();

    // Eis 14: wachtwoord wordt alleen vergeleken met de hash, nooit leesbaar opgeslagen
    if ($gebruiker && password_verify($wachtwoord, $gebruiker['wachtwoord_hash'])) {
        session_regenerate_id(true);
        $_SESSION['gebruiker'] = [
            'id'   => (int)$gebruiker['id'],
            'naam' => $gebruiker['voornaam'] . ' ' . $gebruiker['achternaam'],
            'rol'  => $gebruiker['rol'],
        ];
        db()->prepare('UPDATE gebruiker SET laatst_ingelogd = NOW() WHERE id = ?')->execute([$gebruiker['id']]);
        doorsturen('index.php');
    }
    // Zelfde melding bij onbekend e-mailadres of fout wachtwoord
    $fout = 'E-mailadres of wachtwoord is onjuist.';
}

$paginatitel = 'Inloggen';
require __DIR__ . '/includes/header.php';
?>
<div class="card login-kaart shadow-sm">
    <div class="card-body p-4">
        <h1 class="h4 mb-3">Inloggen</h1>
        <?php if ($fout): ?><div class="alert alert-danger"><?= e($fout) ?></div><?php endif; ?>
        <form method="post" autocomplete="off">
            <?= csrf_veld() ?>
            <div class="mb-3">
                <label class="form-label" for="email">E-mailadres</label>
                <input class="form-control" type="email" id="email" name="email" value="<?= e($email) ?>" required autofocus>
            </div>
            <div class="mb-3">
                <label class="form-label" for="wachtwoord">Wachtwoord</label>
                <input class="form-control" type="password" id="wachtwoord" name="wachtwoord" required>
            </div>
            <button class="btn btn-vb w-100" type="submit">Inloggen</button>
        </form>
    </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
