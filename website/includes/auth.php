<?php
require_once __DIR__ . '/functies.php';

const ROL_MANAGEMENT = 'management';
const ROL_MAGAZIJN   = 'magazijnmedewerker';
const ROL_VERDELER   = 'verdeler';
const ALLE_ROLLEN    = [ROL_MANAGEMENT, ROL_MAGAZIJN, ROL_VERDELER];

function ingelogde_gebruiker(): ?array
{
    return $_SESSION['gebruiker'] ?? null;
}

/** Eis 13: alleen gebruikers met een van deze rollen mogen de pagina zien. */
function vereis_rol(array $rollen): array
{
    $g = ingelogde_gebruiker();
    if ($g === null) {
        doorsturen('login.php');
    }
    // Controleer bij elk verzoek of het account nog actief is en welke rol het nu heeft
    $stmt = db()->prepare('SELECT r.naam FROM gebruiker g JOIN rol r ON r.id = g.rol_id WHERE g.id = ? AND g.actief = 1');
    $stmt->execute([$g['id']]);
    $rol = $stmt->fetchColumn();
    if ($rol === false) {
        $_SESSION = [];
        session_destroy();
        doorsturen('login.php');
    }
    $g['rol'] = $_SESSION['gebruiker']['rol'] = $rol;
    if (!in_array($g['rol'], $rollen, true)) {
        http_response_code(403);
        $paginatitel = 'Geen toegang';
        require __DIR__ . '/header.php';
        echo '<div class="alert alert-danger">Je hebt geen toegang tot deze pagina met de rol <strong>' . e($g['rol']) . '</strong>.</div>';
        require __DIR__ . '/footer.php';
        exit;
    }
    return $g;
}

function heeft_rol(string $rol): bool
{
    $g = ingelogde_gebruiker();
    return $g !== null && $g['rol'] === $rol;
}
