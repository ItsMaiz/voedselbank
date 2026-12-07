<?php
// Eis 7: voor welke klanten moeten in een bepaalde week nog pakketten samengesteld worden?
require_once __DIR__ . '/includes/auth.php';
$g = vereis_rol([ROL_MAGAZIJN]);

$datum = gekozen_week_datum();
[$maandag, $zondag] = week_grenzen($datum);

$stmt = db()->prepare(
    "SELECT k.id, k.gezinsnaam, k.postcode, k.plaats,
            k.aantal_volwassenen, k.aantal_kinderen, k.aantal_babys,
            pk.id AS pakket_id, pk.pakketnummer, pk.status,
            (SELECT GROUP_CONCAT(w.naam SEPARATOR ', ') FROM klant_wens kw JOIN wens w ON w.id = kw.wens_id WHERE kw.klant_id = k.id) AS wensen
     FROM klant k
     LEFT JOIN pakket pk ON pk.klant_id = k.id AND pk.samenstel_datum BETWEEN ? AND ?
     WHERE k.actief = 1
       AND (pk.id IS NULL OR pk.status = 'in_samenstelling')
     ORDER BY pk.id IS NOT NULL, k.gezinsnaam"
);
$stmt->execute([$maandag, $zondag]);
$klanten = $stmt->fetchAll();

$stmt = db()->prepare("SELECT COUNT(*) FROM pakket WHERE samenstel_datum BETWEEN ? AND ? AND status <> 'in_samenstelling'");
$stmt->execute([$maandag, $zondag]);
$klaar = (int)$stmt->fetchColumn();

$paginatitel = 'Weekoverzicht';
require __DIR__ . '/includes/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
    <h1 class="h3 mb-0">Nog te maken pakketten, week <?= date('W', strtotime($datum)) ?> <small class="text-muted fs-6"><?= datum_nl($maandag) ?> t/m <?= datum_nl($zondag) ?></small></h1>
    <form method="get"><input class="form-control" type="week" name="week" value="<?= week_waarde($datum) ?>" onchange="this.form.submit()"></form>
</div>
<p><span class="badge bg-danger"><?= count($klanten) ?> nog te doen</span> <span class="badge bg-success"><?= $klaar ?> klaar</span></p>
<table class="table table-striped bg-white">
    <thead><tr><th>Klant</th><th>Postcode</th><th>Gezin</th><th>Wensen</th><th>Stand</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($klanten as $k): ?>
        <tr>
            <td><?= e($k['gezinsnaam']) ?></td>
            <td><?= e($k['postcode']) ?> <?= e($k['plaats']) ?></td>
            <td class="small"><?= (int)$k['aantal_volwassenen'] ?> volw., <?= (int)$k['aantal_kinderen'] ?> kind., <?= (int)$k['aantal_babys'] ?> baby</td>
            <td class="small"><?= e($k['wensen'] ?? '-') ?></td>
            <td><?= $k['pakket_id'] ? '<span class="badge bg-warning text-dark">in samenstelling</span>' : '<span class="badge bg-danger">geen pakket</span>' ?></td>
            <td class="text-end">
                <?php if ($k['pakket_id']): ?>
                    <a class="btn btn-sm btn-outline-primary" href="pakket.php?id=<?= $k['pakket_id'] ?>">Verder vullen</a>
                <?php else: ?>
                    <form method="post" action="pakketten.php" class="d-inline">
                        <?= csrf_veld() ?><input type="hidden" name="week" value="<?= week_waarde($datum) ?>">
                        <button class="btn btn-sm btn-vb" name="klant_id" value="<?= $k['id'] ?>">Pakket aanmaken</button>
                    </form>
                <?php endif; ?>
            </td>
        </tr>
    <?php endforeach; ?>
    <?php if (!$klanten): ?><tr><td colspan="6" class="text-center text-muted">Alle pakketten voor deze week zijn klaar.</td></tr><?php endif; ?>
    </tbody>
</table>
<?php require __DIR__ . '/includes/footer.php'; ?>
