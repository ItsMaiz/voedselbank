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
        $_SESSION['laatst_actief'] = time();
        // De eerste pagina na het inloggen markeert dit tabblad als ingelogd (zie includes/header.php)
        $_SESSION['tab_markeren'] = true;
        db()->prepare('UPDATE gebruiker SET laatst_ingelogd = NOW() WHERE id = ?')->execute([$gebruiker['id']]);
        doorsturen('index.php');
    }
    // Zelfde melding bij onbekend e-mailadres of fout wachtwoord
    $fout = 'E-mailadres of wachtwoord is onjuist.';
}

// Uitleg tonen als iemand automatisch is uitgelogd
$reden = $_GET['reden'] ?? ($_SESSION['uitlog_reden'] ?? '');
unset($_SESSION['uitlog_reden']);
$uitleg = [
    'tab'  => 'Je bent uitgelogd omdat het tabblad of de browser was gesloten. Log opnieuw in.',
    'stil' => 'Je bent uitgelogd omdat je 30 minuten niets hebt gedaan. Log opnieuw in.',
][$reden] ?? '';

$paginatitel = 'Inloggen';
require __DIR__ . '/includes/header.php';
?>
<div class="login-scherm">
    <div class="login-paneel d-none d-md-flex flex-column justify-content-center">
        <h2 class="mb-3">Samen zorgen we dat elk pakket goed gevuld is.</h2>
        <p class="mb-0">Log in om pakketten samen te stellen, je rooster te bekijken of de voorraad te beheren.</p>
    </div>
    <div class="login-formulier">
        <h1 class="h3 mb-1">Inloggen</h1>
        <p class="text-muted mb-4">Gebruik je e-mailadres van de voedselbank.</p>
        <?php if ($uitleg && !$fout): ?><div class="alert alert-info"><?= e($uitleg) ?></div><?php endif; ?>
        <?php if ($fout): ?><div class="alert alert-danger"><?= e($fout) ?></div><?php endif; ?>
        <form method="post" autocomplete="off">
            <?= csrf_veld() ?>
            <div class="mb-3">
                <label class="form-label fw-semibold" for="email">E-mailadres</label>
                <input class="form-control form-control-lg" type="email" id="email" name="email" value="<?= e($email) ?>" required autofocus>
            </div>
            <div class="mb-4">
                <label class="form-label fw-semibold" for="wachtwoord">Wachtwoord</label>
                <input class="form-control form-control-lg" type="password" id="wachtwoord" name="wachtwoord" required>
            </div>
            <button class="btn btn-vb btn-lg w-100" type="submit">Inloggen</button>
        </form>
        <p class="text-muted small text-center mt-4 mb-0">Wachtwoord vergeten? Vraag het aan management.</p>
    </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
