<?php
require_once __DIR__ . '/includes/auth.php';
$g = vereis_rol([ROL_MANAGEMENT, ROL_MAGAZIJN, ROL_VERDELER]);
$paginatitel = 'Start';
require __DIR__ . '/includes/header.php';
?>
<h1 class="h3 mb-4">Welkom, <?= e($g['naam']) ?></h1>
<div class="row g-3">
<?php if ($g['rol'] === ROL_MANAGEMENT): ?>
    <?php foreach ([
        ['producten.php', 'Producten', 'Producten toevoegen, wijzigen en verwijderen'],
        ['leveranciers.php', 'Leveranciers', 'Leveranciers toevoegen, wijzigen en verwijderen'],
        ['leveringen.php', 'Leveringen', 'Leveringen invoeren en bekijken'],
        ['leveranciers_per_categorie.php', 'Leveranciers per productgroep', 'Overzicht per categorie'],
        ['grafiek.php', 'Grafiek', 'Verdeling leveringen per productgroep (porties)'],
        ['gebruikers.php', 'Gebruikers', 'Accounts aanmaken, rol geven, wachtwoord resetten'],
    ] as [$link, $titel, $tekst]): ?>
    <div class="col-md-4"><a class="card h-100 text-decoration-none" href="<?= $link ?>"><div class="card-body"><h2 class="h5"><?= $titel ?></h2><p class="text-muted mb-0"><?= $tekst ?></p></div></a></div>
    <?php endforeach; ?>
<?php elseif ($g['rol'] === ROL_MAGAZIJN): ?>
    <div class="col-md-6"><a class="card h-100 text-decoration-none" href="pakketten.php"><div class="card-body"><h2 class="h5">Pakketten</h2><p class="text-muted mb-0">Pakketten aanmaken en vullen</p></div></a></div>
    <div class="col-md-6"><a class="card h-100 text-decoration-none" href="weekoverzicht.php"><div class="card-body"><h2 class="h5">Weekoverzicht</h2><p class="text-muted mb-0">Voor welke klanten moet deze week nog een pakket gemaakt worden?</p></div></a></div>
    <div class="col-md-6"><a class="card h-100 text-decoration-none" href="product_wensen.php"><div class="card-body"><h2 class="h5">Productkenmerken</h2><p class="text-muted mb-0">Voor welke wensen is een product niet geschikt?</p></div></a></div>
<?php else: ?>
    <div class="col-12"><div class="alert alert-info">De pagina's voor verdelers (eisen 9 t/m 12) vallen buiten deze opdracht.</div></div>
<?php endif; ?>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
