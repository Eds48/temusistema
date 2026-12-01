<?php
require __DIR__ . '/app.php';
require __DIR__ . '/actions.php';

if (!$user) {
    redirect('login.php');
}

if ($user['role'] !== 'Vadovas') {
    http_response_code(403);
    page_start('Prieiga negalima');
    error_box('Neturite teisės redaguoti temų.');
    page_end();
    exit;
}

$id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT);
$sql = 'SELECT pavadinimas, aprasymas, maksStudentu FROM tema
        WHERE id_Tema = ? AND fk_vadovo_id = ? AND archived_at IS NULL';
$topic = query($sql, [$id ?: 0, $user['id_Naudotojas']])->fetch();
if (!$topic) {
    http_response_code(404);
    page_start('Tema nerasta');
    error_box('Tema nerasta arba neturite teisės jos redaguoti.');
    page_end();
    exit;
}

$error = '';
$title = $topic['pavadinimas'];
$description = $topic['aprasymas'];
$capacity = $topic['maksStudentu'];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = input('title');
    $description = input('description');
    $capacity = input('capacity');
    try {
        if (input('action') !== 'edit_topic' || input('id') !== (string)$id) {
            throw new RuntimeException('Neteisinga redagavimo užklausa.');
        }
        flash(perform_action($user));
        redirect('dashboard.php?view=topics');
    } catch (RuntimeException $e) {
        $error = $e instanceof PDOException ? 'Pakeitimų išsaugoti nepavyko. Bandykite dar kartą.' : $e->getMessage();
    }
}
page_start('Redaguoti temą');
?>
<section class="panel narrow">
    <h1>Redaguoti temą</h1>
    <?php error_box($error); ?>
    <form method="post">
        <input type="hidden" name="action" value="edit_topic">
        <input type="hidden" name="id" value="<?= (int)$id ?>">
        <label for="title">Temos pavadinimas</label>
        <input id="title" name="title" maxlength="255" value="<?= e($title) ?>" required>
        <label for="description">Aprašymas (neprivaloma)</label>
        <textarea id="description" name="description" maxlength="255"><?= e($description) ?></textarea>
        <label for="capacity">Studentų skaičius</label>
        <input id="capacity" name="capacity" type="number" min="1" max="100" value="<?= e($capacity) ?>" required>
        <div class="form-actions">
            <button type="submit">Išsaugoti pakeitimus</button>
            <a class="button secondary" href="dashboard.php?view=topics">Atšaukti</a>
        </div>
    </form>
</section>
<?php page_end(); ?>
