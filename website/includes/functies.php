<?php
// Beveiligde sessie-instellingen
ini_set('session.cookie_httponly', '1');
ini_set('session.use_strict_mode', '1');
ini_set('session.cookie_samesite', 'Strict');
// De sessie-cookie heeft geen einddatum: hij verdwijnt als de browser wordt gesloten
ini_set('session.cookie_lifetime', '0');
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/** Na zoveel seconden niets doen wordt een ingelogde gebruiker automatisch uitgelogd. */
const SESSIE_MAX_STIL = 1800; // 30 minuten

if (isset($_SESSION['gebruiker'])) {
    if (time() - ($_SESSION['laatst_actief'] ?? time()) > SESSIE_MAX_STIL) {
        // Te lang niets gedaan: sessie leegmaken, de volgende pagina stuurt door naar het inlogscherm
        $_SESSION = ['uitlog_reden' => 'stil'];
        session_regenerate_id(true);
    } else {
        $_SESSION['laatst_actief'] = time();
    }
}

require_once __DIR__ . '/db.php';

/** HTML-veilig maken van uitvoer (tegen XSS). */
function e($waarde): string
{
    return htmlspecialchars((string)$waarde, ENT_QUOTES, 'UTF-8');
}

/** CSRF-token voor formulieren. */
function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_veld(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

function controleer_csrf(): void
{
    if (!hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')) {
        http_response_code(400);
        exit('Ongeldig formulier. Ga terug en probeer het opnieuw.');
    }
}

function melding(string $tekst, string $soort = 'success'): void
{
    $_SESSION['melding'] = ['tekst' => $tekst, 'soort' => $soort];
}

function doorsturen(string $url): void
{
    header('Location: ' . $url);
    exit;
}

/** Datum van de donderdag (samenstel-dag) in de week van $datum. */
function donderdag_van_week(string $datum): string
{
    $d = new DateTime($datum);
    $d->modify('monday this week')->modify('+3 days');
    return $d->format('Y-m-d');
}

function datum_nl(?string $datum): string
{
    return $datum ? date('d-m-Y', strtotime($datum)) : '-';
}

/** Maandag t/m zondag van de week waarin $datum valt. */
function week_grenzen(string $datum): array
{
    $d = new DateTime($datum);
    $maandag = (clone $d)->modify('monday this week');
    $zondag = (clone $maandag)->modify('+6 days');
    return [$maandag->format('Y-m-d'), $zondag->format('Y-m-d')];
}

/** Gekozen week uit ?week=2026-W50, standaard de huidige week. Geeft een datum in die week terug. */
function gekozen_week_datum(): string
{
    $week = $_GET['week'] ?? $_POST['week'] ?? '';
    if (preg_match('/^(\d{4})-W(\d{2})$/', $week, $m)) {
        return (new DateTime())->setISODate((int)$m[1], (int)$m[2])->format('Y-m-d');
    }
    return date('Y-m-d');
}

function week_waarde(string $datum): string
{
    return date('o-\WW', strtotime($datum));
}

/** Gekozen maand uit ?maand=2026-12, standaard de huidige maand. Geeft 'YYYY-MM' terug. */
function gekozen_maand(): string
{
    $maand = $_GET['maand'] ?? $_POST['maand'] ?? '';
    return preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $maand) ? $maand : date('Y-m');
}

/** Alle datums (Y-m-d) van een maand. */
function dagen_van_maand(string $maand): array
{
    $dagen = [];
    $d = new DateTime($maand . '-01');
    $eind = (clone $d)->modify('last day of this month');
    while ($d <= $eind) {
        $dagen[] = $d->format('Y-m-d');
        $d->modify('+1 day');
    }
    return $dagen;
}

function dagnaam(string $datum): string
{
    return ['zo', 'ma', 'di', 'wo', 'do', 'vr', 'za'][(int)date('w', strtotime($datum))];
}

function maand_naam(string $maand): string
{
    $namen = ['januari','februari','maart','april','mei','juni','juli','augustus','september','oktober','november','december'];
    return $namen[(int)substr($maand, 5, 2) - 1] . ' ' . substr($maand, 0, 4);
}

function maand_verschuif(string $maand, int $aantal): string
{
    return (new DateTime($maand . '-01'))->modify(($aantal >= 0 ? '+' : '') . $aantal . ' month')->format('Y-m');
}

/** Wachtwoordeisen: minimaal 8 tekens, met een letter en een cijfer. Geeft een foutmelding of null terug. */
function controleer_wachtwoord(string $wachtwoord, string $herhaling): ?string
{
    if (strlen($wachtwoord) < 8) return 'Het wachtwoord moet minimaal 8 tekens hebben.';
    if (!preg_match('/[A-Za-z]/', $wachtwoord) || !preg_match('/\d/', $wachtwoord)) return 'Het wachtwoord moet minstens één letter en één cijfer bevatten.';
    if ($wachtwoord !== $herhaling) return 'De twee wachtwoorden zijn niet gelijk.';
    return null;
}

/** Dag 3, wensen-check: namen van de wensen van een klant waarvoor een product niet geschikt is. */
function niet_geschikt_voor(int $product_id, int $klant_id): array
{
    $stmt = db()->prepare('SELECT w.naam FROM product_niet_geschikt png
                           JOIN klant_wens kw ON kw.wens_id = png.wens_id AND kw.klant_id = ?
                           JOIN wens w ON w.id = png.wens_id
                           WHERE png.product_id = ? ORDER BY w.naam');
    $stmt->execute([$klant_id, $product_id]);
    return $stmt->fetchAll(PDO::FETCH_COLUMN);
}

// Dag 5: baby-check. Is de kolom product.alleen_baby er al (06_dag5_babyproducten.sql geimporteerd)?
// Zo niet, dan blijft de site gewoon werken zonder de baby-check.
function baby_check_aan(): bool
{
    return db_heeft('baby', "SHOW COLUMNS FROM product LIKE 'alleen_baby'");
}

// Controle of een uitbreiding van de database er al is. Zo'n controle (SHOW ...) is op XAMPP relatief traag,
// daarom wordt het antwoord "ja" onthouden in de sessie en maar een keer per keer inloggen gevraagd.
function db_heeft(string $sleutel, string $sql): bool
{
    if (!empty($_SESSION['db_klaar'][$sleutel])) return true;
    $klaar = (bool)db()->query($sql)->fetch();
    if ($klaar) $_SESSION['db_klaar'][$sleutel] = true;
    return $klaar;
}

// Dag 4: houdbaarheid. Een levering is over datum als de houdbaarheidsdatum (THT) voor vandaag ligt.
// Er wordt met de datum van vandaag gerekend, dus dit is elke dag vanzelf bijgewerkt.
// Geeft het aantal leveringen dat over datum is en nog niet uit de voorraad is gehaald.
// Geeft 0 als 05_dag4_houdbaarheid.sql nog niet is geimporteerd, zodat de rest van de site blijft werken.
function tel_over_datum(): int
{
    try {
        return (int)db()->query(
            'SELECT COUNT(*) FROM levering lv JOIN product p ON p.id = lv.product_id
             WHERE lv.houdbaar_tot < CURDATE() AND lv.afgeboekt_op IS NULL AND p.actief = 1'
        )->fetchColumn();
    } catch (PDOException $ex) {
        return 0;
    }
}

// Dag 5: planning met tijden en vaste weekdiensten (database/07_dag5_planning_tijden.sql).
// Toont een duidelijke melding als het SQL-bestand nog niet is geimporteerd.
function vereis_planning_tijden(): void
{
    if (db_heeft('planning', "SHOW TABLES LIKE 'planning_vast'")) return;
    $paginatitel = 'Planning';
    $g = ingelogde_gebruiker();
    require __DIR__ . '/header.php';
    echo '<div class="alert alert-warning">Importeer eerst het bestand <code>database/07_dag5_planning_tijden.sql</code> in phpMyAdmin. Daarna werkt de planning met tijden.</div>';
    require __DIR__ . '/footer.php';
    exit;
}

/** Tijd uit de database (09:00:00) als 09:00; leeg als er geen tijd is. */
function tijd_kort(?string $tijd): string
{
    return $tijd ? substr($tijd, 0, 5) : '';
}

/** Twee tijden als "09:00 - 13:00"; leeg als er geen tijden zijn. */
function tijden_tekst(?string $van, ?string $tot): string
{
    return $van && $tot ? tijd_kort($van) . ' - ' . tijd_kort($tot) : '';
}

/** Geldige tijd uit een formulier (uu:mm), anders null. */
function lees_tijd($waarde): ?string
{
    return is_string($waarde) && preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $waarde) ? $waarde : null;
}

// De planning loopt vanzelf door: voor elke vaste weekdienst worden de diensten voor de komende 4 weken aangemaakt.
// Dit draait bij het openen van een planningspagina, hooguit een keer per dag per ingelogde gebruiker,
// en doet alleen iets als er nieuwe dagen bij moeten komen. Wie zich voor een dag "niet beschikbaar" heeft gemeld, wordt die dag overgeslagen.
// Een dienst die het management voor een dag heeft weggehaald, komt niet terug (gegenereerd_tot onthoudt tot waar we zijn).
function werk_planning_bij(int $dagen_vooruit = 28, bool $nu = false): void
{
    // Een keer per dag is genoeg: daarna wordt deze functie direct overgeslagen ($nu = true na het maken van een vaste dienst)
    if (!$nu && ($_SESSION['planning_bijgewerkt'] ?? '') === date('Y-m-d')) return;
    $_SESSION['planning_bijgewerkt'] = date('Y-m-d');
    $pdo = db();
    $tot = date('Y-m-d', strtotime('+' . $dagen_vooruit . ' days'));
    $stmt = $pdo->prepare('SELECT * FROM planning_vast WHERE actief = 1 AND (gegenereerd_tot IS NULL OR gegenereerd_tot < ?)');
    $stmt->execute([$tot]);
    $vast = $stmt->fetchAll();
    if (!$vast) return;
    $maak = $pdo->prepare(
        'INSERT IGNORE INTO planning (datum, functie_id, gebruiker_id, begintijd, eindtijd, vast_id)
         SELECT ?, ?, ?, ?, ?, ? FROM DUAL
         WHERE NOT EXISTS (SELECT 1 FROM beschikbaarheid b WHERE b.gebruiker_id = ? AND b.datum = ? AND b.beschikbaar = 0)'
    );
    $klaar = $pdo->prepare('UPDATE planning_vast SET gegenereerd_tot = ? WHERE id = ?');
    $pdo->beginTransaction();
    foreach ($vast as $v) {
        $dag = max(date('Y-m-d'), $v['gegenereerd_tot'] ? date('Y-m-d', strtotime($v['gegenereerd_tot'] . ' +1 day')) : date('Y-m-d'));
        for (; $dag <= $tot; $dag = date('Y-m-d', strtotime($dag . ' +1 day'))) {
            if ((int)date('N', strtotime($dag)) !== (int)$v['weekdag']) continue;
            $maak->execute([$dag, $v['functie_id'], $v['gebruiker_id'], $v['begintijd'], $v['eindtijd'], $v['id'], $v['gebruiker_id'], $dag]);
        }
        $klaar->execute([$tot, $v['id']]);
    }
    $pdo->commit();
}
