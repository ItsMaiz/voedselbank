<?php
require_once __DIR__ . '/includes/auth.php';
$g = vereis_rol([ROL_MANAGEMENT, ROL_MAGAZIJN, ROL_VERDELER]);
$paginatitel = 'Start';
// Dag 3: tegel met icoon en diepte-effect (zie css/stijl.css .tegel)
function tegel(string $link, string $titel, string $tekst, string $icoon, string $kolom = 'col-md-4'): string
{
    $iconen = [
        'doos' => '<path d="M3 7l9-4 9 4-9 4-9-4z"/><path d="M3 7v10l9 4 9-4V7"/><path d="M12 11v10"/>',
        'kalender' => '<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M3 10h18M8 3v4M16 3v4"/>',
        'label' => '<path d="M20 12l-8 8-9-9V3h8z"/><circle cx="7.5" cy="7.5" r="1.5"/>',
        'truck' => '<path d="M3 6h11v10H3zM14 10h4l3 3v3h-7"/><circle cx="7" cy="18" r="2"/><circle cx="17" cy="18" r="2"/>',
        'mensen' => '<circle cx="9" cy="8" r="3"/><path d="M3 20c0-3 3-5 6-5s6 2 6 5"/><circle cx="17" cy="9" r="2.5"/><path d="M15 15c3 0 6 1.5 6 4.5"/>',
        'grafiek' => '<path d="M4 20V10M10 20V4M16 20v-7M22 20H2"/>',
        'klok' => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
        'lijst' => '<path d="M8 6h13M8 12h13M8 18h13M3 6h.01M3 12h.01M3 18h.01"/>',
    ];
    return '<div class="' . $kolom . '"><a class="card tegel h-100 text-decoration-none" href="' . $link . '"><div class="card-body p-4">'
        . '<span class="tegel-icoon"><svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $iconen[$icoon] . '</svg></span>'
        . '<h2 class="h5">' . $titel . '</h2><p class="text-muted mb-0">' . $tekst . '</p></div></a></div>';
}
require __DIR__ . '/includes/header.php';
?>
<h1 class="h3 mb-4">Welkom, <?= e($g['naam']) ?></h1>
<div class="row g-3">
<?php if ($g['rol'] === ROL_MANAGEMENT): ?>
    <?php foreach ([
        ['producten.php', 'Producten', 'Producten toevoegen, wijzigen en verwijderen', 'doos'],
        ['leveranciers.php', 'Leveranciers', 'Leveranciers toevoegen, wijzigen en verwijderen', 'truck'],
        ['leveringen.php', 'Leveringen', 'Leveringen invoeren en bekijken', 'lijst'],
        ['leveranciers_per_categorie.php', 'Leveranciers per productgroep', 'Overzicht per categorie', 'label'],
        ['grafiek.php', 'Grafiek', 'Verdeling leveringen per productgroep (porties)', 'grafiek'],
        ['gebruikers.php', 'Gebruikers', 'Accounts aanmaken, rol geven, wachtwoord resetten', 'mensen'],
    ] as [$link, $titel, $tekst, $icoon]): ?>
    <?= tegel($link, $titel, $tekst, $icoon) ?>
    <?php endforeach; ?>
<?php elseif ($g['rol'] === ROL_MAGAZIJN): ?>
    <?= tegel('pakketten.php', 'Pakketten', 'Pakketten aanmaken en vullen', 'doos') ?>
    <?= tegel('weekoverzicht.php', 'Weekoverzicht', 'Voor welke klanten moet deze week nog een pakket gemaakt worden?', 'kalender') ?>
    <?= tegel('product_wensen.php', 'Productkenmerken', 'Voor welke wensen is een product niet geschikt?', 'label') ?>
    <?php $over_datum = tel_over_datum(); ?>
    <?= tegel('houdbaarheid.php', 'Houdbaarheid', $over_datum ? $over_datum . ' ' . ($over_datum === 1 ? 'levering is' : 'leveringen zijn') . ' over datum en moet' . ($over_datum === 1 ? '' : 'en') . ' uit de voorraad' : 'Niets over datum. Bekijk wat bijna over datum gaat', 'klok') ?>
<?php endif; ?>
<?php if ($g['rol'] !== ROL_VERDELER): ?>
    <?= tegel('mijn_rooster.php', 'Mijn rooster', 'Wanneer ben ik ingepland?', 'kalender') ?>
<?php else: ?>
    <div class="col-12"><div class="alert alert-info">De pagina's voor verdelers (eisen 9 t/m 12) vallen buiten deze opdracht.</div></div>
<?php endif; ?>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
