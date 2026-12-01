<?php
require __DIR__ . '/app.php';

$search = $_GET['search'] ?? '';
$search = is_string($search) ? trim($search) : '';
$supervisorId = filter_var($_GET['supervisor'] ?? '', FILTER_VALIDATE_INT, [
    'options' => ['min_range' => 1],
]);
$hasFilters = $search !== '' || $supervisorId !== false;

$error = '';
$topics = [];
$supervisors = [];

if ($conn) {
    try {
        $supervisors = query(
            "SELECT DISTINCT n.id_Naudotojas, n.vardas, n.pavarde
             FROM naudotojas n
             JOIN tema t ON t.fk_vadovo_id = n.id_Naudotojas
             WHERE t.statusas = 'Patvirtinta' AND t.archived_at IS NULL
             ORDER BY n.pavarde, n.vardas, n.id_Naudotojas"
        )->fetchAll();

        $sql = "SELECT t.*, CONCAT(n.vardas, ' ', n.pavarde) AS vadovas,
                    (SELECT COUNT(*) FROM rezervacija r
                     WHERE r.fk_Temaid_Tema = t.id_Tema AND r.statusas <> 'Atsaukta') AS uzimta
                FROM tema t
                JOIN naudotojas n ON n.id_Naudotojas = t.fk_vadovo_id
                WHERE t.statusas = 'Patvirtinta' AND t.archived_at IS NULL";
        $params = [];

        if ($search !== '') {
            $sql .= ' AND LOCATE(?, t.pavadinimas) > 0';
            $params[] = $search;
        }

        if ($supervisorId !== false) {
            $sql .= ' AND t.fk_vadovo_id = ?';
            $params[] = $supervisorId;
        }

        $topics = query($sql . ' ORDER BY t.pavadinimas', $params)->fetchAll();
    } catch (PDOException $e) {
        $error = 'Temų sąrašo gauti nepavyko. Patikrinkite, ar paruošta duomenų bazė.';
    }
}

page_start('Temų sąrašas');
?>
<section class="panel intro">
    <h1><?= e($config['title']) ?></h1>
    <p><strong>Darbo autorius:</strong> <?= e($config['author']) ?></p>
</section>

<?php error_box($error); ?>

<?php if ($conn && !$error): ?>
    <h2>Temų sąrašas</h2>

    <form class="panel" action="index.php" method="get" role="search" aria-label="Temų paieška">
        <div class="form-fields">
            <div>
                <label for="search">Temos pavadinimas</label>
                <input id="search" name="search" type="search" maxlength="255" value="<?= e($search) ?>">
            </div>
            <div>
                <label for="supervisor">Vadovas</label>
                <select id="supervisor" name="supervisor">
                    <option value="">Visi vadovai</option>
                    <?php foreach ($supervisors as $supervisor): ?>
                        <?php $id = (int)$supervisor['id_Naudotojas']; ?>
                        <option value="<?= $id ?>" <?= $id === $supervisorId ? 'selected' : '' ?>>
                            <?= e($supervisor['vardas'] . ' ' . $supervisor['pavarde']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
        <div class="form-actions">
            <button type="submit">Ieškoti</button>
            <?php if ($hasFilters): ?>
                <a class="button secondary" href="index.php">Išvalyti filtrus</a>
            <?php endif; ?>
        </div>
    </form>

    <?php if (!$topics): ?>
        <p class="panel" role="status">
            <?= $hasFilters
                ? 'Pagal pasirinktus filtrus temų nerasta.'
                : 'Šiuo metu nėra patvirtintų temų.' ?>
        </p>
    <?php else: ?>
        <div class="grid">
            <?php foreach ($topics as $t): ?>
                <article class="panel result">
                    <h3><?= e($t['pavadinimas']) ?></h3>
                    <p class="description"><?= e($t['aprasymas']) ?></p>
                    <p><strong>Vadovas:</strong> <?= e($t['vadovas']) ?></p>
                    <p><strong>Laisvų vietų:</strong> <?= max(0, $t['maksStudentu'] - $t['uzimta']) ?> iš <?= (int)$t['maksStudentu'] ?></p>
                    <a class="button" href="tema.php?id=<?= (int)$t['id_Tema'] ?>">Peržiūrėti temą</a>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
<?php endif; ?>
<?php page_end(); ?>