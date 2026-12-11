<?php
// Gemeenschappelijk: medewerkers geven zelf aan wanneer ze beschikbaar zijn en welke functies ze willen doen
require_once __DIR__ . '/includes/auth.php';
$g = vereis_rol(ALLE_ROLLEN);
vereis_planning_tijden();
werk_planning_bij(); // Dag 5: vaste weekdiensten lopen vanzelf door

$maand = gekozen_maand();
$vandaag = date('Y-m-d');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    controleer_csrf();
    $pdo = db();
    $pdo->beginTransaction();

    // Functievoorkeuren
    $pdo->prepare('DELETE FROM gebruiker_functie WHERE gebruiker_id = ?')->execute([$g['id']]);
    $ins = $pdo->prepare('INSERT INTO gebruiker_functie (gebruiker_id, functie_id) SELECT ?, id FROM functie WHERE id = ? AND actief = 1');
    foreach (array_unique(array_map('intval', $_POST['functies'] ?? [])) as $fid) {
        $ins->execute([$g['id'], $fid]);
    }

    // Beschikbaarheid per dag (alleen vandaag en later mag aangepast worden)
    $opslaan = $pdo->prepare('INSERT INTO beschikbaarheid (gebruiker_id, datum, beschikbaar, opmerking, van, tot) VALUES (?, ?, ?, ?, ?, ?)
                              ON DUPLICATE KEY UPDATE beschikbaar = VALUES(beschikbaar), opmerking = VALUES(opmerking), van = VALUES(van), tot = VALUES(tot)');
    $wis = $pdo->prepare('DELETE FROM beschikbaarheid WHERE gebruiker_id = ? AND datum = ?');
    $afmelden = $pdo->prepare('DELETE FROM planning WHERE gebruiker_id = ? AND datum = ? AND vast_id IS NOT NULL');
    $vervallen = 0;
    foreach (dagen_van_maand($maand) as $dag) {
        if ($dag < $vandaag) continue;
        $keuze = $_POST['dag'][$dag] ?? '';
        $opmerking = mb_substr(trim($_POST['opmerking'][$dag] ?? ''), 0, 255);
        if ($keuze === '1' || $keuze === '0') {
            // Dag 5: tijden alleen bij "Ja", en alleen als de eindtijd na de begintijd ligt
            $van = $keuze === '1' ? lees_tijd($_POST['van'][$dag] ?? null) : null;
            $tot = $keuze === '1' ? lees_tijd($_POST['tot'][$dag] ?? null) : null;
            if (!$van || !$tot || $tot <= $van) { if ($van || $tot) $tijd_fout = true; $van = $tot = null; }
            $opslaan->execute([$g['id'], $dag, (int)$keuze, $opmerking ?: null, $van, $tot]);
            // Niet beschikbaar op een dag met een vaste weekdienst: die dienst vervalt voor deze dag
            if ($keuze === '0') $vervallen += $afmelden->execute([$g['id'], $dag]) ? $afmelden->rowCount() : 0;
        } else {
            $wis->execute([$g['id'], $dag]);
        }
    }
    $pdo->commit();
    if (!empty($tijd_fout)) melding('Opgeslagen, maar bij minstens één dag klopten de tijden niet (eindtijd moet na de begintijd liggen); die tijden zijn leeg gelaten.', 'warning');
    else melding('Je beschikbaarheid en functievoorkeuren zijn opgeslagen.' . ($vervallen ? ' Je vaste dienst vervalt op ' . $vervallen . ' dag(en) waarop je niet beschikbaar bent.' : ''));
    doorsturen('beschikbaarheid.php?maand=' . $maand);
}

$functies = db()->query('SELECT * FROM functie WHERE actief = 1 ORDER BY naam')->fetchAll();
$stmt = db()->prepare('SELECT functie_id FROM gebruiker_functie WHERE gebruiker_id = ?');
$stmt->execute([$g['id']]);
$mijn_functies = array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));

$dagen = dagen_van_maand($maand);
$stmt = db()->prepare('SELECT datum, beschikbaar, opmerking, van, tot FROM beschikbaarheid WHERE gebruiker_id = ? AND datum BETWEEN ? AND ?');
$stmt->execute([$g['id'], $dagen[0], end($dagen)]);
$opgegeven = [];
foreach ($stmt->fetchAll() as $r) $opgegeven[$r['datum']] = $r;

$stmt = db()->prepare('SELECT p.datum, CONCAT(f.naam, IF(p.begintijd IS NULL, "", CONCAT(" ", TIME_FORMAT(p.begintijd, "%H:%i"), " - ", TIME_FORMAT(p.eindtijd, "%H:%i")))) AS naam FROM planning p JOIN functie f ON f.id = p.functie_id WHERE p.gebruiker_id = ? AND p.datum BETWEEN ? AND ?');
$stmt->execute([$g['id'], $dagen[0], end($dagen)]);
$ingepland = array_column($stmt->fetchAll(), 'naam', 'datum');

$paginatitel = 'Mijn beschikbaarheid';
require __DIR__ . '/includes/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
    <h1 class="h3 mb-0">Mijn beschikbaarheid</h1>
    <div class="btn-group">
        <a class="btn btn-outline-secondary" href="?maand=<?= maand_verschuif($maand, -1) ?>">&larr;</a>
        <span class="btn btn-outline-secondary disabled text-dark"><?= maand_naam($maand) ?></span>
        <a class="btn btn-outline-secondary" href="?maand=<?= maand_verschuif($maand, 1) ?>">&rarr;</a>
    </div>
</div>
<form method="post">
    <?= csrf_veld() ?><input type="hidden" name="maand" value="<?= e($maand) ?>">
    <div class="card card-body bg-white mb-3">
        <h2 class="h6">Welke functies wil je uitvoeren?</h2>
        <div class="d-flex flex-wrap gap-3">
            <?php foreach ($functies as $f): ?>
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" name="functies[]" value="<?= $f['id'] ?>" id="f<?= $f['id'] ?>" <?= in_array((int)$f['id'], $mijn_functies, true) ? 'checked' : '' ?>>
                    <label class="form-check-label" for="f<?= $f['id'] ?>" title="<?= e($f['omschrijving']) ?>"><?= e($f['naam']) ?></label>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
    <div class="mb-2">
        <button type="button" class="btn btn-sm btn-outline-success" onclick="alles('1')">Hele maand beschikbaar</button>
        <button type="button" class="btn btn-sm btn-outline-secondary" onclick="alles('')">Alles leegmaken</button>
    </div>
    <p class="small text-muted">Kies Ja en vul in van hoe laat tot hoe laat je kunt. Laat je de tijden leeg, dan ben je de hele dag beschikbaar.</p>
    <div class="table-responsive">
    <table class="table table-sm bg-white align-middle">
        <thead><tr><th>Datum</th><th>Beschikbaar</th><th>Van</th><th>Tot</th><th>Opmerking</th><th>Ingepland</th></tr></thead>
        <tbody>
        <?php foreach ($dagen as $dag):
            $verleden = $dag < $vandaag;
            $waarde = isset($opgegeven[$dag]) ? (string)$opgegeven[$dag]['beschikbaar'] : '';
            $weekend = in_array(date('w', strtotime($dag)), ['0', '6']); ?>
            <tr class="<?= $verleden ? 'text-muted' : '' ?> <?= $weekend ? 'table-light' : '' ?>">
                <td class="text-nowrap"><?= dagnaam($dag) ?> <?= datum_nl($dag) ?></td>
                <td class="text-nowrap">
                    <?php foreach (['1' => 'Ja', '0' => 'Nee', '' => 'Niet opgegeven'] as $w => $label): ?>
                        <div class="form-check form-check-inline">
                            <input class="form-check-input dagkeuze" type="radio" name="dag[<?= $dag ?>]" value="<?= $w ?>" id="d<?= $dag . $w ?>" <?= $waarde === (string)$w ? 'checked' : '' ?> <?= $verleden ? 'disabled' : '' ?>>
                            <label class="form-check-label small" for="d<?= $dag . $w ?>"><?= $label ?></label>
                        </div>
                    <?php endforeach; ?>
                </td>
                <td><input class="form-control form-control-sm" style="width: 110px" type="time" name="van[<?= $dag ?>]" value="<?= e(tijd_kort($opgegeven[$dag]['van'] ?? null)) ?>" <?= $verleden ? 'disabled' : '' ?> aria-label="Beschikbaar vanaf"></td>
                <td><input class="form-control form-control-sm" style="width: 110px" type="time" name="tot[<?= $dag ?>]" value="<?= e(tijd_kort($opgegeven[$dag]['tot'] ?? null)) ?>" <?= $verleden ? 'disabled' : '' ?> aria-label="Beschikbaar tot"></td>
                <td><input class="form-control form-control-sm" name="opmerking[<?= $dag ?>]" maxlength="255" value="<?= e($opgegeven[$dag]['opmerking'] ?? '') ?>" <?= $verleden ? 'disabled' : '' ?>></td>
                <td><?= isset($ingepland[$dag]) ? '<span class="badge bg-success">' . e($ingepland[$dag]) . '</span>' : '' ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>
    <button class="btn btn-vb">Opslaan</button>
</form>
<script>
function alles(waarde) {
    document.querySelectorAll('.dagkeuze:not(:disabled)').forEach(r => { if (r.value === waarde) r.checked = true; });
}
</script>
<?php require __DIR__ . '/includes/footer.php'; ?>
