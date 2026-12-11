<?php
$g = ingelogde_gebruiker();
$huidige = basename($_SERVER['SCRIPT_NAME']);
function nav_link(string $bestand, string $label, string $huidige): string
{
    $actief = $bestand === $huidige ? ' active' : '';
    return '<li class="nav-item"><a class="nav-link' . $actief . '" href="' . $bestand . '">' . $label . '</a></li>';
}
?>
<!DOCTYPE html>
<html lang="nl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($paginatitel ?? 'Voedselbank') ?> - Voedselbank Geldermalsen</title>
    <!-- Bootstrap staat lokaal, zodat de site ook snel is als internet traag is of ontbreekt -->
    <link href="css/bootstrap.min.css" rel="stylesheet">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <!-- Lettertypes laden op de achtergrond: de pagina wacht er niet op -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Space+Grotesk:wght@600;700&display=swap" rel="stylesheet" media="print" onload="this.media='all'">
    <link href="css/stijl.css" rel="stylesheet">
    <?php if ($g && !empty($_SESSION['tab_markeren'])): unset($_SESSION['tab_markeren']); ?>
    <!-- Net ingelogd: dit tabblad onthoudt dat er hier is ingelogd. Dat geheugen verdwijnt als het tabblad sluit. -->
    <script>sessionStorage.setItem('vb_ingelogd', '1');</script>
    <?php elseif ($g): ?>
    <!-- Veiligheid: is dit een nieuw tabblad (of was de browser gesloten), dan eerst uitloggen -->
    <script>if (!sessionStorage.getItem('vb_ingelogd')) { location.replace('logout.php?reden=tab'); }</script>
    <?php endif; ?>
</head>
<body>
<nav class="navbar navbar-expand-xl navbar-dark bg-vb mb-4" data-bs-theme="dark">
    <div class="container">
        <a class="navbar-brand d-flex align-items-center" href="index.php">
            <span class="logo-blok"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="#1b5e20" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 7l9-4 9 4-9 4-9-4z"/><path d="M3 7v10l9 4 9-4V7"/><path d="M12 11v10"/></svg></span>
            Voedselbank Geldermalsen</a>
        <?php if ($g): ?>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#menu"><span class="navbar-toggler-icon"></span></button>
        <div class="collapse navbar-collapse" id="menu">
            <ul class="navbar-nav me-auto flex-wrap">
                <?php if ($g['rol'] === ROL_MANAGEMENT): ?>
                    <?= nav_link('producten.php', 'Producten', $huidige) ?>
                    <?= nav_link('leveranciers.php', 'Leveranciers', $huidige) ?>
                    <?= nav_link('leveringen.php', 'Leveringen', $huidige) ?>
                    <?= nav_link('leveranciers_per_categorie.php', 'Per productgroep', $huidige) ?>
                    <?= nav_link('grafiek.php', 'Grafiek', $huidige) ?>
                    <?= nav_link('gebruikers.php', 'Gebruikers', $huidige) ?>
                <?php elseif ($g['rol'] === ROL_MAGAZIJN): ?>
                    <?= nav_link('pakketten.php', 'Pakketten', $huidige) ?>
                    <?= nav_link('weekoverzicht.php', 'Weekoverzicht', $huidige) ?>
                    <?= nav_link('product_wensen.php', 'Productkenmerken', $huidige) ?>
                    <?php $over_datum = tel_over_datum(); ?>
                    <?= nav_link('houdbaarheid.php', '<span class="text-nowrap">Houdbaarheid' . ($over_datum ? ' <span class="badge text-bg-warning">' . $over_datum . '</span>' : '') . '</span>', $huidige) ?>
                <?php endif; ?>
                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle<?= in_array($huidige, ['beschikbaarheid.php','mijn_rooster.php','planning.php','dag_planning.php','functies.php']) ? ' active' : '' ?>" href="#" data-bs-toggle="dropdown">Planning</a>
                    <ul class="dropdown-menu">
                        <li><a class="dropdown-item" href="beschikbaarheid.php">Mijn beschikbaarheid</a></li>
                        <li><a class="dropdown-item" href="mijn_rooster.php">Mijn rooster</a></li>
                        <li><a class="dropdown-item" href="planning.php">Totale planning</a></li>
                        <?php if ($g['rol'] === ROL_MANAGEMENT): ?>
                        <li><hr class="dropdown-divider"></li>
                        <li><a class="dropdown-item" href="functies.php">Functies beheren</a></li>
                        <?php endif; ?>
                    </ul>
                </li>
            </ul>
            <a class="navbar-text me-3 text-decoration-none text-nowrap" href="wachtwoord.php" title="Wachtwoord wijzigen"><?= e($g['naam']) ?> <span class="d-xl-none d-xxl-inline">(<?= e($g['rol']) ?>)</span></a>
            <a class="btn btn-outline-light btn-sm" href="logout.php">Uitloggen</a>
        </div>
        <?php endif; ?>
    </div>
</nav>
<main class="container">
<?php if (!empty($_SESSION['melding'])): $m = $_SESSION['melding']; unset($_SESSION['melding']); ?>
    <div class="alert alert-<?= e($m['soort']) ?> alert-dismissible fade show">
        <?= e($m['tekst']) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>
