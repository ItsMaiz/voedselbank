<?php
// Eis 1: leverancier toevoegen of wijzigen
require_once __DIR__ . '/includes/auth.php';
$g = vereis_rol([ROL_MANAGEMENT]);

$soorten = ['supermarkt', 'groothandel', 'boer', 'bedrijf', 'instelling', 'overheid', 'particulier'];
$velden = ['bedrijfsnaam', 'soort', 'straat', 'huisnummer', 'postcode', 'plaats', 'contactpersoon', 'email', 'telefoon'];
$id = (int)($_GET['id'] ?? 0);
$lev = array_fill_keys($velden, '') + ['actief' => 1];

if ($id) {
    $stmt = db()->prepare('SELECT * FROM leverancier WHERE id = ?');
    $stmt->execute([$id]);
    $lev = $stmt->fetch();
    if (!$lev) doorsturen('leveranciers.php');
}

$fouten = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    controleer_csrf();
    foreach ($velden as $v) {
        $lev[$v] = trim($_POST[$v] ?? '');
    }
    $lev['postcode'] = strtoupper($lev['postcode']);
    $lev['actief'] = isset($_POST['actief']) ? 1 : 0;

    if ($lev['bedrijfsnaam'] === '') $fouten[] = 'Vul een bedrijfsnaam in.';
    if (!in_array($lev['soort'], $soorten, true)) $fouten[] = 'Kies een soort leverancier.';
    if ($lev['postcode'] !== '' && !preg_match('/^[1-9][0-9]{3} ?[A-Z]{2}$/', $lev['postcode'])) $fouten[] = 'Postcode is ongeldig (bijv. 4191 AB).';
    if ($lev['email'] !== '' && !filter_var($lev['email'], FILTER_VALIDATE_EMAIL)) $fouten[] = 'E-mailadres is ongeldig.';

    if (!$fouten) {
        $waarden = array_map(fn($v) => $lev[$v] === '' ? null : $lev[$v], $velden);
        $waarden[] = $lev['actief'];
        if ($id) {
            $set = implode(', ', array_map(fn($v) => "$v = ?", $velden));
            db()->prepare("UPDATE leverancier SET $set, actief = ? WHERE id = ?")->execute([...$waarden, $id]);
        } else {
            $kolommen = implode(', ', $velden);
            $vraag = implode(', ', array_fill(0, count($velden) + 1, '?'));
            db()->prepare("INSERT INTO leverancier ($kolommen, actief) VALUES ($vraag)")->execute($waarden);
        }
        melding('Leverancier opgeslagen.');
        doorsturen('leveranciers.php');
    }
}

$paginatitel = $id ? 'Leverancier wijzigen' : 'Nieuwe leverancier';
require __DIR__ . '/includes/header.php';
?>
<h1 class="h3 mb-3"><?= e($paginatitel) ?></h1>
<?php if ($fouten): ?><div class="alert alert-danger"><ul class="mb-0"><?php foreach ($fouten as $f): ?><li><?= e($f) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
<form method="post" class="card card-body bg-white" style="max-width: 720px">
    <?= csrf_veld() ?>
    <div class="row g-3">
        <div class="col-md-8"><label class="form-label">Bedrijfsnaam *</label><input class="form-control" name="bedrijfsnaam" value="<?= e($lev['bedrijfsnaam']) ?>" required></div>
        <div class="col-md-4"><label class="form-label">Soort *</label>
            <select class="form-select" name="soort" required>
                <option value="">Kies...</option>
                <?php foreach ($soorten as $s): ?><option <?= $s === $lev['soort'] ? 'selected' : '' ?>><?= $s ?></option><?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-8"><label class="form-label">Straat</label><input class="form-control" name="straat" value="<?= e($lev['straat']) ?>"></div>
        <div class="col-md-4"><label class="form-label">Huisnummer</label><input class="form-control" name="huisnummer" value="<?= e($lev['huisnummer']) ?>"></div>
        <div class="col-md-4"><label class="form-label">Postcode</label><input class="form-control" name="postcode" value="<?= e($lev['postcode']) ?>"></div>
        <div class="col-md-8"><label class="form-label">Plaats</label><input class="form-control" name="plaats" value="<?= e($lev['plaats']) ?>"></div>
        <div class="col-md-12"><label class="form-label">Contactpersoon</label><input class="form-control" name="contactpersoon" value="<?= e($lev['contactpersoon']) ?>"></div>
        <div class="col-md-6"><label class="form-label">E-mail</label><input class="form-control" type="email" name="email" value="<?= e($lev['email']) ?>"></div>
        <div class="col-md-6"><label class="form-label">Telefoon</label><input class="form-control" name="telefoon" value="<?= e($lev['telefoon']) ?>"></div>
        <div class="col-12 form-check ms-2"><input class="form-check-input" type="checkbox" name="actief" id="actief" <?= $lev['actief'] ? 'checked' : '' ?>><label class="form-check-label" for="actief">Actief</label></div>
    </div>
    <div class="mt-3"><button class="btn btn-vb">Opslaan</button> <a class="btn btn-link" href="leveranciers.php">Annuleren</a></div>
</form>
<?php require __DIR__ . '/includes/footer.php'; ?>
