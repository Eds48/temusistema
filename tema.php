<?php
require __DIR__ . '/app.php';
require __DIR__ . '/actions.php';

$id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT);
$topic = null;

if ($conn && $id) {
    $sql = "SELECT t.*, CONCAT(n.vardas, ' ', n.pavarde) AS vadovas,
                (SELECT COUNT(*) FROM rezervacija r
                 WHERE r.fk_Temaid_Tema = t.id_Tema AND r.statusas <> 'Atsaukta') AS uzimta
            FROM tema t
            JOIN naudotojas n ON n.id_Naudotojas = t.fk_vadovo_id
            WHERE t.id_Tema = ? AND t.statusas = 'Patvirtinta' AND t.archived_at IS NULL";
    $topic = query($sql, [$id])->fetch();
}

if (!$topic) {
    http_response_code($conn ? 404 : 503);
    page_start('Tema nerasta');
    if ($conn) {
        error_box('Tema nerasta arba dar nepatvirtinta.');
    }
    echo '<a href="index.php">Grįžti į temų sąrašą</a>';
    page_end();
    exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$user) {
        redirect('login.php');
    }

    try {
        if (input('action') !== 'reserve' || input('id') !== (string)$id) {
            throw new RuntimeException('Neteisinga rezervavimo užklausa.');
        }
        flash(perform_action($user));
        redirect('dashboard.php?view=reservations');
    } 
    catch (RuntimeException $e) {
        if ($conn->inTransaction()) {
            $conn->rollBack();
        }
        $error = $e instanceof PDOException ? 'Rezervuoti nepavyko. Bandykite dar kartą.' : $e->getMessage();
    }
}

$isStudent = $user && $user['role'] === 'Studentas';
if ($isStudent) {
    $sql = "SELECT id_Rezervacija FROM rezervacija
            WHERE fk_Naudotojasid_Naudotojas = ? AND statusas <> 'Atsaukta' LIMIT 1";
    $hasActive = (bool)query($sql, [$user['id_Naudotojas']])->fetch();
}
$freePlaces = max(0, $topic['maksStudentu'] - $topic['uzimta']);

page_start($topic['pavadinimas']);
?>
<p><a href="index.php">← Grįžti į temų sąrašą</a></p>
<section class="panel">
    <h1><?= e($topic['pavadinimas']) ?></h1>
    <?php error_box($error); ?>
    <p class="description"><?= e($topic['aprasymas']) ?></p>
    <p><strong>Vadovas:</strong> <?= e($topic['vadovas']) ?></p>
    <p><strong>Laisvų vietų:</strong> <?= $freePlaces ?> iš <?= (int)$topic['maksStudentu'] ?></p>
    <p><strong>Būsena:</strong> Patvirtinta</p>

    <?php if (!$user): ?>
        <p>Norėdami rezervuoti temą, prisijunkite kaip studentas.</p>
        <a class="button" href="login.php">Prisijungti</a>
    <?php elseif (!$isStudent): ?>
        <p>Temas rezervuoja studentai.</p>
    <?php elseif ($hasActive): ?>
        <p>Jau turite aktyvią rezervaciją. Norėdami pasirinkti kitą temą, pirmiausia atšaukite esamą.</p>
        <a class="button" href="dashboard.php?view=reservations">Mano rezervacijos</a>
    <?php elseif ($freePlaces === 0): ?>
        <p class="error">Šioje temoje nebėra laisvų vietų.</p>
    <?php else: ?>
        <p>Rezervaciją peržiūrės ir patvirtins temos vadovas.</p>
        <form method="post">
            <input type="hidden" name="action" value="reserve">
            <input type="hidden" name="id" value="<?= (int)$id ?>">
            <button type="submit">Rezervuoti temą</button>
        </form>
    <?php endif; ?>
</section>
<?php page_end(); ?>

