<?php
// Eis 4: grafiek met verdeling van leveringen over productgroepen, op basis van porties
require_once __DIR__ . '/includes/auth.php';
$g = vereis_rol([ROL_MANAGEMENT]);

$van = $_GET['van'] ?? date('Y-m-d', strtotime('-3 months'));
$tot = $_GET['tot'] ?? date('Y-m-d');
if (!DateTime::createFromFormat('Y-m-d', $van)) $van = date('Y-m-d', strtotime('-3 months'));
if (!DateTime::createFromFormat('Y-m-d', $tot)) $tot = date('Y-m-d');

$stmt = db()->prepare(
    'SELECT c.naam, COALESCE(SUM(lv.aantal * p.porties_per_eenheid), 0) AS porties
     FROM categorie c
     LEFT JOIN product p ON p.categorie_id = c.id
     LEFT JOIN levering lv ON lv.product_id = p.id AND lv.leverdatum BETWEEN ? AND ?
     GROUP BY c.id, c.naam ORDER BY c.id'
);
$stmt->execute([$van, $tot]);
$data = $stmt->fetchAll();
$totaal = array_sum(array_column($data, 'porties'));

$paginatitel = 'Grafiek leveringen';
require __DIR__ . '/includes/header.php';
?>
<h1 class="h3 mb-3">Verdeling leveringen per productgroep (porties)</h1>
<form method="get" class="row g-2 mb-4 align-items-end">
    <div class="col-auto"><label class="form-label">Van</label><input class="form-control" type="date" name="van" value="<?= e($van) ?>"></div>
    <div class="col-auto"><label class="form-label">Tot en met</label><input class="form-control" type="date" name="tot" value="<?= e($tot) ?>"></div>
    <div class="col-auto"><button class="btn btn-outline-secondary">Toon</button></div>
</form>
<div class="row g-4">
    <div class="col-lg-7"><div class="card card-body bg-white"><canvas id="grafiek" height="320"></canvas></div></div>
    <div class="col-lg-5">
        <table class="table table-sm bg-white">
            <thead><tr><th>Productgroep</th><th class="text-end">Porties</th><th class="text-end">%</th></tr></thead>
            <tbody>
            <?php foreach ($data as $d): ?>
                <tr><td><?= e($d['naam']) ?></td><td class="text-end"><?= number_format((float)$d['porties'], 0, ',', '.') ?></td>
                    <td class="text-end"><?= $totaal ? number_format($d['porties'] / $totaal * 100, 1, ',', '.') : '0' ?></td></tr>
            <?php endforeach; ?>
            </tbody>
            <tfoot><tr class="fw-bold"><td>Totaal</td><td class="text-end"><?= number_format((float)$totaal, 0, ',', '.') ?></td><td class="text-end">100</td></tr></tfoot>
        </table>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
new Chart(document.getElementById('grafiek'), {
    type: 'pie',
    data: {
        labels: <?= json_encode(array_column($data, 'naam')) ?>,
        datasets: [{
            data: <?= json_encode(array_map('floatval', array_column($data, 'porties'))) ?>,
            backgroundColor: ['#2e7d32','#f9a825','#1565c0','#8d6e63','#e65100','#6a1b9a','#00838f','#c2185b','#546e7a']
        }]
    },
    options: { plugins: { legend: { position: 'right' } } }
});
</script>
<?php require __DIR__ . '/includes/footer.php'; ?>
