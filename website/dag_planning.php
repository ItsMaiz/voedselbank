<?php
// Gemeenschappelijk: management maakt de planning voor een dag op basis van de opgegeven beschikbaarheid
require_once __DIR__ . '/includes/auth.php';
$g = vereis_rol([ROL_MANAGEMENT]);
vereis_planning_tijden();
werk_planning_bij(); // Dag 5: vaste weekdiensten lopen vanzelf door

$datum = $_GET['datum'] ?? date('Y-m-d');
if (!DateTime::createFromFormat('Y-m-d', $datum)) $datum = date('Y-m-d');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    controleer_csrf();
    $actie = $_POST['actie'] ?? '';
    if ($actie === 'inplannen') {
        $gid = (int)($_POST['gebruiker_id'] ?? 0);
        $fid = (int)($_POST['functie_id'] ?? 0);
        $begin = lees_tijd($_POST['begintijd'] ?? null); // Dag 5: dienst met tijden
        $eind = lees_tijd($_POST['eindtijd'] ?? null);
        $stmt = db()->prepare('SELECT beschikbaar FROM beschikbaarheid WHERE gebruiker_id = ? AND datum = ?');
        $stmt->execute([$gid, $datum]);
        $beschikbaar = $stmt->fetchColumn();
        if (!$gid || !$fid) {
            melding('Kies een medewerker.', 'danger');
        } elseif (!$begin || !$eind || $eind <= $begin) {
            melding('Vul een begintijd en een eindtijd in; de eindtijd moet na de begintijd liggen.', 'danger');
        } elseif ($beschikbaar === 0 || $beschikbaar === '0') {
            melding('Deze medewerker heeft aangegeven dat hij/zij niet beschikbaar is op deze dag.', 'danger');
        } else {
            try {
                $pdo = db();
                $pdo->beginTransaction();
                $vast_id = null;
                if (isset($_POST['elke_week'])) {
                    // Vaste weekdienst: elke week op deze weekdag; werk_planning_bij() maakt de volgende weken aan
                    $pdo->prepare('INSERT INTO planning_vast (weekdag, functie_id, gebruiker_id, begintijd, eindtijd, gegenereerd_tot) VALUES (?, ?, ?, ?, ?, ?)')
                        ->execute([(int)date('N', strtotime($datum)), $fid, $gid, $begin, $eind, max($datum, date('Y-m-d'))]);
                    $vast_id = (int)$pdo->lastInsertId();
                }
                $pdo->prepare('INSERT INTO planning (datum, functie_id, gebruiker_id, ingepland_door, begintijd, eindtijd, vast_id) VALUES (?, ?, ?, ?, ?, ?, ?)')
                    ->execute([$datum, $fid, $gid, $g['id'], $begin, $eind, $vast_id]);
                $pdo->commit();
                werk_planning_bij(28, true);
                melding('Medewerker ingepland van ' . $begin . ' tot ' . $eind . ' uur' . ($vast_id ? ', elke week op ' . ['zondag', 'maandag', 'dinsdag', 'woensdag', 'donderdag', 'vrijdag', 'zaterdag'][(int)date('w', strtotime($datum))] . '.' : '.'));
            } catch (PDOException $ex) {
                if ($pdo->inTransaction()) $pdo->rollBack();
                melding(isset($_POST['elke_week']) ? 'Deze medewerker is op deze dag al ingepland of heeft op deze weekdag al een vaste dienst.' : 'Deze medewerker is op deze dag al ingepland op een andere functie.', 'warning');
            }
        }
    } elseif ($actie === 'verwijderen') {
        db()->prepare('DELETE FROM planning WHERE id = ? AND datum = ?')->execute([(int)$_POST['planning_id'], $datum]);
        melding('Medewerker uit de planning gehaald.');
    } elseif ($actie === 'vast_stoppen') {
        // Vaste weekdienst stoppen: de diensten na vandaag die eruit kwamen verdwijnen, wat al geweest is blijft staan
        $vid = (int)($_POST['vast_id'] ?? 0);
        db()->prepare('DELETE FROM planning WHERE vast_id = ? AND datum >= ?')->execute([$vid, max($datum, date('Y-m-d'))]);
        db()->prepare('DELETE FROM planning_vast WHERE id = ?')->execute([$vid]);
        melding('Vaste weekdienst gestopt vanaf ' . datum_nl(max($datum, date('Y-m-d'))) . '.');
    }
    doorsturen('dag_planning.php?datum=' . $datum);
}

$functies = db()->query('SELECT * FROM functie WHERE actief = 1 ORDER BY id')->fetchAll();

$stmt = db()->prepare('SELECT p.id, p.functie_id, p.gebruiker_id, p.begintijd, p.eindtijd, p.vast_id, CONCAT(g.voornaam, " ", g.achternaam) AS naam
                       FROM planning p JOIN gebruiker g ON g.id = p.gebruiker_id WHERE p.datum = ? ORDER BY p.begintijd, g.voornaam');
$stmt->execute([$datum]);
$ingepland = [];
$ingepland_ids = [];
foreach ($stmt->fetchAll() as $r) {
    $ingepland[$r['functie_id']][] = $r;
    $ingepland_ids[] = (int)$r['gebruiker_id'];
}

// Medewerkers die nog niet zijn ingepland, met hun beschikbaarheid en functievoorkeuren
$stmt = db()->prepare(
    'SELECT g.id, CONCAT(g.voornaam, " ", g.achternaam) AS naam, b.beschikbaar, b.opmerking, b.van, b.tot,
            GROUP_CONCAT(gf.functie_id) AS functie_ids
     FROM gebruiker g
     LEFT JOIN beschikbaarheid b ON b.gebruiker_id = g.id AND b.datum = ?
     LEFT JOIN gebruiker_functie gf ON gf.gebruiker_id = g.id
     WHERE g.actief = 1
     GROUP BY g.id, b.beschikbaar, b.opmerking, b.van, b.tot
     ORDER BY b.beschikbaar DESC, g.voornaam'
);
$stmt->execute([$datum]);
$medewerkers = $stmt->fetchAll();

$paginatitel = 'Dagplanning';
require __DIR__ . '/includes/header.php';
$vorige = date('Y-m-d', strtotime($datum . ' -1 day'));
$volgende = date('Y-m-d', strtotime($datum . ' +1 day'));
?>
<a class="small" href="planning.php?maand=<?= substr($datum, 0, 7) ?>">&larr; Terug naar totale planning</a>
<div class="d-flex justify-content-between align-items-center my-2 flex-wrap gap-2">
    <h1 class="h3 mb-0">Dagplanning <?= dagnaam($datum) ?> <?= datum_nl($datum) ?></h1>
    <div class="btn-group">
        <a class="btn btn-outline-secondary" href="?datum=<?= $vorige ?>">&larr;</a>
        <form method="get"><input class="form-control" type="date" name="datum" value="<?= e($datum) ?>" onchange="this.form.submit()"></form>
        <a class="btn btn-outline-secondary" href="?datum=<?= $volgende ?>">&rarr;</a>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-8">
        <?php foreach ($functies as $f): ?>
        <div class="card bg-white mb-3">
            <div class="card-header d-flex justify-content-between"><strong><?= e($f['naam']) ?></strong><span class="text-muted small"><?= count($ingepland[$f['id']] ?? []) ?> ingepland</span></div>
            <div class="card-body">
                <?php foreach ($ingepland[$f['id']] ?? [] as $p): ?>
                    <form method="post" class="d-inline-block me-2 mb-2">
                        <?= csrf_veld() ?><input type="hidden" name="actie" value="verwijderen">
                        <span class="badge bg-success fs-6"><?= e($p['naam']) ?> <span class="fw-normal"><?= tijden_tekst($p['begintijd'], $p['eindtijd']) ?><?= $p['vast_id'] ? ' ↻' : '' ?></span>
                            <button class="btn btn-sm btn-link text-white p-0 ms-1" name="planning_id" value="<?= $p['id'] ?>" title="Alleen deze dag uit de planning halen">&times;</button>
                        </span>
                    </form>
                    <?php if ($p['vast_id']): ?>
                    <form method="post" class="d-inline-block me-3 mb-2"><?= csrf_veld() ?><input type="hidden" name="actie" value="vast_stoppen">
                        <button class="btn btn-sm btn-outline-secondary py-0" name="vast_id" value="<?= $p['vast_id'] ?>" title="Vaste weekdienst stoppen vanaf deze dag">Stop vaste dienst</button></form>
                    <?php endif; ?>
                <?php endforeach; ?>
                <form method="post" class="d-flex gap-2 mt-1 flex-wrap align-items-center">
                    <?= csrf_veld() ?><input type="hidden" name="actie" value="inplannen"><input type="hidden" name="functie_id" value="<?= $f['id'] ?>">
                    <select class="form-select form-select-sm" name="gebruiker_id" required>
                        <option value="">Medewerker kiezen...</option>
                        <?php foreach ($medewerkers as $m):
                            if (in_array((int)$m['id'], $ingepland_ids, true) || $m['beschikbaar'] === 0) continue;
                            $wil = in_array((string)$f['id'], explode(',', (string)$m['functie_ids']), true); ?>
                            <option value="<?= $m['id'] ?>"><?= e($m['naam']) ?><?= $m['beschikbaar'] === 1 ? ' (beschikbaar' . (tijden_tekst($m['van'], $m['tot']) ? ' ' . tijden_tekst($m['van'], $m['tot']) : '') . ')' : ' (geen opgave)' ?><?= $wil ? ' ★' : '' ?></option>
                        <?php endforeach; ?>
                    </select>
                    <input class="form-control form-control-sm" style="width: 110px" type="time" name="begintijd" value="09:00" required aria-label="Begintijd">
                    <span class="small">tot</span>
                    <input class="form-control form-control-sm" style="width: 110px" type="time" name="eindtijd" value="13:00" required aria-label="Eindtijd">
                    <div class="form-check mb-0"><input class="form-check-input" type="checkbox" name="elke_week" id="week<?= $f['id'] ?>"><label class="form-check-label small" for="week<?= $f['id'] ?>">Elke week</label></div>
                    <button class="btn btn-sm btn-vb text-nowrap">Inplannen</button>
                </form>
            </div>
        </div>
        <?php endforeach; ?>
        <p class="small text-muted">★ = medewerker wil deze functie graag doen. Medewerkers die "niet beschikbaar" hebben opgegeven, kun je niet inplannen. ↻ = vaste weekdienst: die loopt elke week vanzelf door, tot je op "Stop vaste dienst" klikt. Met het kruisje haal je iemand alleen voor deze dag uit de planning.</p>
    </div>
    <div class="col-lg-4">
        <div class="card bg-white">
            <div class="card-header"><strong>Beschikbaarheid deze dag</strong></div>
            <ul class="list-group list-group-flush small">
                <?php foreach ($medewerkers as $m): ?>
                    <li class="list-group-item d-flex justify-content-between">
                        <span><?= e($m['naam']) ?><?= $m['opmerking'] ? '<br><span class="text-muted">' . e($m['opmerking']) . '</span>' : '' ?></span>
                        <?php if (in_array((int)$m['id'], $ingepland_ids, true)): ?><span class="badge bg-success align-self-start">ingepland</span>
                        <?php elseif ($m['beschikbaar'] === 1): ?><span class="badge bg-primary align-self-start">beschikbaar<?= tijden_tekst($m['van'], $m['tot']) ? ' ' . tijden_tekst($m['van'], $m['tot']) : '' ?></span>
                        <?php elseif ($m['beschikbaar'] === 0): ?><span class="badge bg-danger align-self-start">niet beschikbaar</span>
                        <?php else: ?><span class="badge bg-light text-dark align-self-start">geen opgave</span><?php endif; ?>
                    </li>
                <?php endforeach; ?>
            </ul>
        </div>
    </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
