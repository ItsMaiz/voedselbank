<?php
// Gebruikersbeheer: gebruiker aanmaken of wijzigen, met rol en versleuteld wachtwoord (eis 13 en 14)
require_once __DIR__ . '/includes/auth.php';
$g = vereis_rol([ROL_MANAGEMENT]);

$id = (int)($_GET['id'] ?? 0);
$gebruiker = ['voornaam' => '', 'achternaam' => '', 'email' => '', 'rol_id' => '', 'actief' => 1];
if ($id) {
    $stmt = db()->prepare('SELECT id, voornaam, achternaam, email, rol_id, actief FROM gebruiker WHERE id = ?');
    $stmt->execute([$id]);
    $gebruiker = $stmt->fetch();
    if (!$gebruiker) doorsturen('gebruikers.php');
}
$rollen = db()->query('SELECT * FROM rol ORDER BY id')->fetchAll();

$fouten = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    controleer_csrf();
    $gebruiker['voornaam'] = trim($_POST['voornaam'] ?? '');
    $gebruiker['achternaam'] = trim($_POST['achternaam'] ?? '');
    $gebruiker['email'] = strtolower(trim($_POST['email'] ?? ''));
    $gebruiker['rol_id'] = (int)($_POST['rol_id'] ?? 0);
    $gebruiker['actief'] = isset($_POST['actief']) ? 1 : 0;
    $wachtwoord = $_POST['wachtwoord'] ?? '';
    $herhaling = $_POST['wachtwoord2'] ?? '';

    if ($gebruiker['voornaam'] === '' || $gebruiker['achternaam'] === '') $fouten[] = 'Vul voornaam en achternaam in.';
    if (!filter_var($gebruiker['email'], FILTER_VALIDATE_EMAIL)) $fouten[] = 'Vul een geldig e-mailadres in.';
    if (!in_array($gebruiker['rol_id'], array_map('intval', array_column($rollen, 'id')), true)) $fouten[] = 'Kies een rol.';
    if ($id === $g['id'] && (!$gebruiker['actief'] || $gebruiker['rol_id'] !== 1)) $fouten[] = 'Je kunt je eigen rol of status niet wijzigen.';
    // Bij een nieuwe gebruiker is een wachtwoord verplicht; bij wijzigen alleen als je het wilt resetten
    if (!$id || $wachtwoord !== '') {
        $fout = controleer_wachtwoord($wachtwoord, $herhaling);
        if ($fout) $fouten[] = $fout;
    }

    if (!$fouten) {
        try {
            $waarden = [$gebruiker['voornaam'], $gebruiker['achternaam'], $gebruiker['email'], $gebruiker['rol_id'], $gebruiker['actief']];
            if ($id) {
                db()->prepare('UPDATE gebruiker SET voornaam = ?, achternaam = ?, email = ?, rol_id = ?, actief = ? WHERE id = ?')
                    ->execute([...$waarden, $id]);
                if ($wachtwoord !== '') {
                    db()->prepare('UPDATE gebruiker SET wachtwoord_hash = ? WHERE id = ?')
                        ->execute([password_hash($wachtwoord, PASSWORD_DEFAULT), $id]);
                }
            } else {
                db()->prepare('INSERT INTO gebruiker (voornaam, achternaam, email, rol_id, actief, wachtwoord_hash) VALUES (?, ?, ?, ?, ?, ?)')
                    ->execute([...$waarden, password_hash($wachtwoord, PASSWORD_DEFAULT)]);
            }
            melding('Gebruiker opgeslagen.');
            doorsturen('gebruikers.php');
        } catch (PDOException $ex) {
            $fouten[] = $ex->getCode() == 23000 ? 'Er bestaat al een gebruiker met dit e-mailadres.' : 'Opslaan is mislukt.';
        }
    }
}

$paginatitel = $id ? 'Gebruiker wijzigen' : 'Nieuwe gebruiker';
require __DIR__ . '/includes/header.php';
?>
<h1 class="h3 mb-3"><?= e($paginatitel) ?></h1>
<?php if ($fouten): ?><div class="alert alert-danger"><ul class="mb-0"><?php foreach ($fouten as $f): ?><li><?= e($f) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
<form method="post" class="card card-body bg-white" style="max-width: 640px" autocomplete="off">
    <?= csrf_veld() ?>
    <div class="row g-3">
        <div class="col-md-6"><label class="form-label">Voornaam *</label><input class="form-control" name="voornaam" value="<?= e($gebruiker['voornaam']) ?>" required></div>
        <div class="col-md-6"><label class="form-label">Achternaam *</label><input class="form-control" name="achternaam" value="<?= e($gebruiker['achternaam']) ?>" required></div>
        <div class="col-md-8"><label class="form-label">E-mailadres (gebruikersnaam) *</label><input class="form-control" type="email" name="email" value="<?= e($gebruiker['email']) ?>" required></div>
        <div class="col-md-4"><label class="form-label">Rol *</label>
            <select class="form-select" name="rol_id" required>
                <option value="">Kies...</option>
                <?php foreach ($rollen as $r): ?><option value="<?= $r['id'] ?>" <?= $r['id'] == $gebruiker['rol_id'] ? 'selected' : '' ?>><?= e($r['naam']) ?></option><?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-6"><label class="form-label">Wachtwoord <?= $id ? '(leeg laten = niet wijzigen)' : '*' ?></label><input class="form-control" type="password" name="wachtwoord" autocomplete="new-password" <?= $id ? '' : 'required' ?>></div>
        <div class="col-md-6"><label class="form-label">Herhaal wachtwoord</label><input class="form-control" type="password" name="wachtwoord2" autocomplete="new-password" <?= $id ? '' : 'required' ?>></div>
        <div class="col-12 form-text mt-0">Minimaal 8 tekens, met minstens één letter en één cijfer. Het wachtwoord wordt versleuteld opgeslagen en is daarna voor niemand meer te lezen.</div>
        <div class="col-12 form-check ms-2"><input class="form-check-input" type="checkbox" name="actief" id="actief" <?= $gebruiker['actief'] ? 'checked' : '' ?>><label class="form-check-label" for="actief">Actief (mag inloggen)</label></div>
    </div>
    <div class="mt-3"><button class="btn btn-vb">Opslaan</button> <a class="btn btn-link" href="gebruikers.php">Annuleren</a></div>
</form>
<?php require __DIR__ . '/includes/footer.php'; ?>
