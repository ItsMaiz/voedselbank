<?php
// Gemeenschappelijk: functies toevoegen, wijzigen of opsplitsen (bijv. Magazijnmedewerker -> Inname + Pakketsamensteller)
require_once __DIR__ . '/includes/auth.php';
$g = vereis_rol([ROL_MANAGEMENT]);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    controleer_csrf();
    $actie = $_POST['actie'] ?? '';
    $naam = trim($_POST['naam'] ?? '');
    $omschrijving = trim($_POST['omschrijving'] ?? '') ?: null;
    $id = (int)($_POST['id'] ?? 0);
    try {
        if ($actie === 'toevoegen' || $actie === 'wijzigen') {
            if ($naam === '') {
                melding('Vul een naam in.', 'danger');
            } elseif ($actie === 'toevoegen') {
                db()->prepare('INSERT INTO functie (naam, omschrijving) VALUES (?, ?)')->execute([$naam, $omschrijving]);
                melding('Functie toegevoegd.');
            } else {
                db()->prepare('UPDATE functie SET naam = ?, omschrijving = ? WHERE id = ?')->execute([$naam, $omschrijving, $id]);
                melding('Functie gewijzigd.');
            }
        } elseif ($actie === 'actief') {
            db()->prepare('UPDATE functie SET actief = 1 - actief WHERE id = ?')->execute([$id]);
            melding('Status van de functie aangepast.');
        }
    } catch (PDOException $ex) {
        melding('Er bestaat al een functie met deze naam.', 'danger');
    }
    doorsturen('functies.php');
}

$functies = db()->query('SELECT f.*, (SELECT COUNT(*) FROM gebruiker_functie gf WHERE gf.functie_id = f.id) AS aantal_medewerkers,
                                (SELECT COUNT(*) FROM planning p WHERE p.functie_id = f.id AND p.datum >= CURDATE()) AS toekomstige_diensten
                         FROM functie f ORDER BY f.actief DESC, f.naam')->fetchAll();

$paginatitel = 'Functies';
require __DIR__ . '/includes/header.php';
?>
<h1 class="h3 mb-3">Functies beheren</h1>
<p class="text-muted">Wil je een functie opsplitsen? Voeg de nieuwe functies toe en zet de oude functie op inactief. De geschiedenis van de planning blijft bewaard.</p>
<form method="post" class="card card-body bg-white mb-4">
    <?= csrf_veld() ?><input type="hidden" name="actie" value="toevoegen">
    <div class="row g-2">
        <div class="col-md-4"><input class="form-control" name="naam" placeholder="Naam nieuwe functie" required></div>
        <div class="col-md-6"><input class="form-control" name="omschrijving" placeholder="Omschrijving"></div>
        <div class="col-md-2"><button class="btn btn-vb w-100">Toevoegen</button></div>
    </div>
</form>
<table class="table bg-white align-middle">
    <thead><tr><th>Naam</th><th>Omschrijving</th><th>Medewerkers</th><th>Komende diensten</th><th>Status</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($functies as $f): ?>
        <tr class="<?= $f['actief'] ? '' : 'text-muted' ?>">
            <td><input form="f<?= $f['id'] ?>" class="form-control form-control-sm" name="naam" value="<?= e($f['naam']) ?>" required></td>
            <td><input form="f<?= $f['id'] ?>" class="form-control form-control-sm" name="omschrijving" value="<?= e($f['omschrijving']) ?>"></td>
            <td><?= (int)$f['aantal_medewerkers'] ?></td>
            <td><?= (int)$f['toekomstige_diensten'] ?></td>
            <td><?= $f['actief'] ? '<span class="badge bg-success">actief</span>' : '<span class="badge bg-secondary">inactief</span>' ?></td>
            <td class="text-end text-nowrap">
                <form method="post" id="f<?= $f['id'] ?>" class="d-inline">
                    <?= csrf_veld() ?><input type="hidden" name="id" value="<?= $f['id'] ?>">
                    <button class="btn btn-sm btn-outline-primary" name="actie" value="wijzigen">Opslaan</button>
                    <button class="btn btn-sm btn-outline-secondary" name="actie" value="actief" formnovalidate><?= $f['actief'] ? 'Inactief maken' : 'Activeren' ?></button>
                </form>
            </td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
<?php require __DIR__ . '/includes/footer.php'; ?>
