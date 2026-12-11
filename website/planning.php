<?php
// Gemeenschappelijk: totale planning, zodat iedereen ziet wie er op welke datum is ingepland
require_once __DIR__ . '/includes/auth.php';
$g = vereis_rol(ALLE_ROLLEN);
vereis_planning_tijden();
werk_planning_bij(); // Dag 5: vaste weekdiensten lopen vanzelf door

$maand = gekozen_maand();
$dagen = dagen_van_maand($maand);
$functies = db()->query('SELECT * FROM functie WHERE actief = 1 ORDER BY id')->fetchAll();

$stmt = db()->prepare('SELECT p.datum, p.functie_id, p.gebruiker_id, p.begintijd, p.eindtijd, CONCAT(g.voornaam, " ", g.achternaam) AS naam
                       FROM planning p JOIN gebruiker g ON g.id = p.gebruiker_id
                       WHERE p.datum BETWEEN ? AND ? ORDER BY p.begintijd, g.voornaam');
$stmt->execute([$dagen[0], end($dagen)]);
$rooster = [];
foreach ($stmt->fetchAll() as $r) {
    $rooster[$r['datum']][$r['functie_id']][] = $r;
}
$is_management = $g['rol'] === ROL_MANAGEMENT;

$paginatitel = 'Totale planning';
require __DIR__ . '/includes/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
    <h1 class="h3 mb-0">Planning <?= maand_naam($maand) ?></h1>
    <div class="btn-group">
        <a class="btn btn-outline-secondary" href="?maand=<?= maand_verschuif($maand, -1) ?>">&larr;</a>
        <a class="btn btn-outline-secondary" href="?maand=<?= date('Y-m') ?>">Deze maand</a>
        <a class="btn btn-outline-secondary" href="?maand=<?= maand_verschuif($maand, 1) ?>">&rarr;</a>
    </div>
</div>
<div class="table-responsive">
<table class="table table-sm table-bordered bg-white small">
    <thead class="table-light"><tr><th>Datum</th><?php foreach ($functies as $f): ?><th><?= e($f['naam']) ?></th><?php endforeach; ?><?php if ($is_management): ?><th></th><?php endif; ?></tr></thead>
    <tbody>
    <?php foreach ($dagen as $dag): $weekend = in_array(date('w', strtotime($dag)), ['0', '6']); ?>
        <tr class="<?= $weekend ? 'table-light text-muted' : '' ?> <?= $dag === date('Y-m-d') ? 'table-warning' : '' ?>">
            <td class="text-nowrap"><?= dagnaam($dag) ?> <?= datum_nl($dag) ?></td>
            <?php foreach ($functies as $f): ?>
                <td>
                    <?php foreach ($rooster[$dag][$f['id']] ?? [] as $p): ?>
                        <span class="badge <?= $p['gebruiker_id'] == $g['id'] ? 'bg-success' : 'bg-secondary' ?>"><?= e($p['naam']) ?><?= tijden_tekst($p['begintijd'], $p['eindtijd']) ? ' ' . tijden_tekst($p['begintijd'], $p['eindtijd']) : '' ?></span><br>
                    <?php endforeach; ?>
                </td>
            <?php endforeach; ?>
            <?php if ($is_management): ?><td><a class="btn btn-sm btn-outline-primary py-0" href="dag_planning.php?datum=<?= $dag ?>">Inplannen</a></td><?php endif; ?>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
</div>
<p class="small text-muted">Groen = jijzelf. Achter elke naam staat de tijd van de dienst. Vaste weekdiensten worden elke dag vanzelf aangevuld tot 4 weken vooruit.</p>
<?php require __DIR__ . '/includes/footer.php'; ?>
