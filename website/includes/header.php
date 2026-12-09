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
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="css/stijl.css" rel="stylesheet">
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-dark bg-vb mb-4">
    <div class="container">
        <a class="navbar-brand fw-bold" href="index.php">Voedselbank Geldermalsen</a>
        <?php if ($g): ?>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#menu"><span class="navbar-toggler-icon"></span></button>
        <div class="collapse navbar-collapse" id="menu">
            <ul class="navbar-nav me-auto">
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
            <a class="navbar-text me-3 text-decoration-none" href="wachtwoord.php" title="Wachtwoord wijzigen"><?= e($g['naam']) ?> (<?= e($g['rol']) ?>)</a>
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
