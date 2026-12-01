<?php
require __DIR__ . '/app.php';
require __DIR__ . '/actions.php';

if (!$user) {
    redirect('login.php');
}

$role = $user['role'];
$userId = $user['id_Naudotojas'];
$isStudent = $role === 'Studentas';
$isAdmin = $role === 'Administratorius';
$isSupervisor = $role === 'Vadovas';

$menu = [
    'home' => 'Apžvalga',
    'reservations' => $isStudent ? 'Mano rezervacijos' : 'Rezervacijų valdymas',
    'topics' => $isStudent ? 'Mano pasiūlytos temos' : 'Temų valdymas',
    'create' => $isAdmin ? 'Pridėti temą' : 'Pasiūlyti temą',
];
if ($isAdmin) {
    $menu['users'] = 'Naudotojai';
}

$view = $_GET['view'] ?? 'home';
if (!is_string($view)) {
    $view = 'home';
}

if (!isset($menu[$view]) && !($view === 'archive' && !$isStudent)) {
    http_response_code(403);
    page_start('Prieiga negalima');
    error_box('Neturite teisės atidaryti šio puslapio.');
    page_end();
    exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        flash(perform_action($user));
        if (input('action') === 'change_user_role' &&
            (int)input('id') === (int)$userId && input('role') !== $role) {
            redirect('dashboard.php');
        }
        redirect('dashboard.php?view=' . $view);
    } catch (RuntimeException $e) {
        if ($conn && $conn->inTransaction()) {
            $conn->rollBack();
        }
        $error = $e instanceof PDOException
            ? 'Operacijos atlikti nepavyko. Bandykite dar kartą.'
            : $e->getMessage();
    }
}

if ($view === 'topics' || $view === 'archive') {
    $sql = "SELECT t.*, CONCAT(n.vardas, ' ', n.pavarde) AS vadovas,
                (SELECT COUNT(*) FROM rezervacija r
                 WHERE r.fk_Temaid_Tema = t.id_Tema AND r.statusas <> 'Atsaukta') AS uzimta
            FROM tema t
            LEFT JOIN naudotojas n ON n.id_Naudotojas = t.fk_vadovo_id";
    $params = [];

    $sql .= $view === 'archive' ? ' WHERE t.archived_at IS NOT NULL' : ' WHERE t.archived_at IS NULL';
    if (!$isAdmin) {
        $sql .= $isStudent ? ' AND t.fk_siulytojo_id = ?' : ' AND t.fk_vadovo_id = ?';
        $params[] = $userId;
    }
    $sql .= $view === 'archive' ? ' ORDER BY t.archived_at DESC, t.id_Tema DESC' : ' ORDER BY t.id_Tema DESC';
    $topics = query($sql, $params)->fetchAll();
}

if ($view === 'reservations') {
    $sql = "SELECT r.*, t.pavadinimas, CONCAT(n.vardas, ' ', n.pavarde) AS studentas
            FROM rezervacija r
            JOIN tema t ON t.id_Tema = r.fk_Temaid_Tema
            JOIN naudotojas n ON n.id_Naudotojas = r.fk_Naudotojasid_Naudotojas";
    $params = [];

    if (!$isAdmin) {
        $sql .= $isStudent ? ' WHERE r.fk_Naudotojasid_Naudotojas = ?' : ' WHERE t.fk_vadovo_id = ?';
        $params[] = $userId;
    }

    $reservations = query($sql . ' ORDER BY r.id_Rezervacija DESC', $params)->fetchAll();
}

if ($view === 'topics' && $isStudent) {
    $sql = "SELECT id_Rezervacija FROM rezervacija
            WHERE fk_Naudotojasid_Naudotojas = ? AND statusas <> 'Atsaukta' LIMIT 1";
    $hasActive = (bool)query($sql, [$userId])->fetch();
}

if ($isAdmin && in_array($view, ['create', 'topics'], true)) {
    $sql = "SELECT id_Naudotojas, vardas, pavarde FROM naudotojas WHERE role = 'Vadovas' ORDER BY pavarde";
    $supervisors = query($sql)->fetchAll();
    $selectedSupervisor = input('supervisor');
}

if ($view == 'create' && $isStudent){
    $sql = "SELECT COUNT(*) fk_siulytojo_id FROM tema WHERE fk_siulytojo_id = ?";
    $siulymai = query($sql, [$userId])->fetchColumn();
}

if ($view === 'users') {
    $accounts = query('SELECT id_Naudotojas, vardas, pavarde, el_pastas, role FROM naudotojas ORDER BY id_Naudotojas')->fetchAll();
}

if ($isStudent) {
    $heading = 'Studento aplinka';
    $intro = 'Pasirinkite vieną temą arba pasiūlykite savo. Rezervaciją patvirtins temos vadovas.';
    $welcome = 'Temų sąraše pasirinkite temą, atidarykite jos aprašymą ir rezervuokite. Skiltyje „Mano rezervacijos“ matysite vadovo sprendimą.';
} elseif ($isAdmin) {
    $heading = 'Administratoriaus aplinka';
    $intro = 'Patvirtinkite naujas temas ir peržiūrėkite sistemos naudotojus bei rezervacijas.';
    $welcome = 'Skiltyje „Temų valdymas“ patvirtinkite pasiūlytas temas. Rezervacijų valdymo skiltyje matysite visų studentų pasirinkimus.';
} else {
    $heading = 'Vadovo aplinka';
    $intro = 'Pasiūlykite temą ir tvarkykite jums pateiktas studentų rezervacijas.';
    $welcome = 'Skiltyje „Rezervacijų valdymas“ patvirtinkite arba atmeskite jūsų temų rezervacijas. Naują temą pateikite administratoriaus patvirtinimui.';
}

function action_button($action, $id, $label) {
    ?>
    <form method="post">
        <input type="hidden" name="action" value="<?= e($action) ?>">
        <input type="hidden" name="id" value="<?= (int)$id ?>">
        <button class="secondary"><?= e($label) ?></button>
    </form>
    <?php
}

page_start('Mano aplinka');
?>
<h1><?= e($heading) ?></h1>
<p class="muted"><?= e($intro) ?></p>
<?php error_box($error); ?>

<nav class="section-menu" aria-label="Aplinkos meniu">
    <?php foreach ($menu as $key => $label): ?>
        <a href="dashboard.php?view=<?= $key ?>" <?= $view === $key ? 'aria-current="page"' : '' ?>>
            <?= e($label) ?>
        </a>
    <?php endforeach; ?>
</nav>

<?php if ($view === 'home'): ?>
    <section class="panel">
        <h2>Sveiki, <?= e($user['vardas']) ?>!</h2>
        <p><?= e($welcome) ?></p>
        <?php if ($isStudent): ?>
            <a class="button" href="index.php">Peržiūrėti temas</a>
        <?php else: ?>
            <a class="button" href="dashboard.php?view=reservations">Peržiūrėti rezervacijas</a>
        <?php endif; ?>
    </section>

<?php elseif ($view === 'reservations'): ?>
    <h2><?= $isStudent ? 'Mano rezervacijos' : 'Studentų rezervacijos' ?></h2>
    <section class="panel table-wrap">
        <?php if (!$reservations): ?>
            <p>Rezervacijų dar nėra.</p>
        <?php else: ?>
            <table>
                <thead>
                    <tr>
                        <th>Tema</th>
                        <?php if (!$isStudent): ?><th>Studentas</th><?php endif; ?>
                        <th>Data</th>
                        <th>Būsena</th>
                        <th>Veiksmai</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($reservations as $reservation): ?>
                        <?php $reservationId = $reservation['id_Rezervacija']; ?>
                        <tr>
                            <td><?= e($reservation['pavadinimas']) ?></td>
                            <?php if (!$isStudent): ?>
                                <td><?= e($reservation['studentas']) ?></td>
                            <?php endif; ?>
                            <td><?= e(substr($reservation['rezervacijos_data'], 0, 10)) ?></td>
                            <td><span class="badge"><?= e(status_name($reservation['statusas'])) ?></span></td>
                            <td class="actions">
                                <?php if ($isStudent && $reservation['statusas'] !== 'Atsaukta'): ?>
                                    <?php action_button('cancel', $reservationId, 'Atšaukti'); ?>
                                <?php elseif (!$isStudent && $reservation['statusas'] === 'Uzrezervuota'): ?>
                                    <?php action_button('confirm', $reservationId, 'Patvirtinti'); ?>
                                    <?php action_button('reject', $reservationId, 'Atmesti'); ?>
                                <?php else: ?>
                                    —
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </section>

<?php elseif ($view === 'topics'): ?>
    <h2><?= $isStudent ? 'Mano pasiūlytos temos' : 'Temos' ?></h2>
    <?php if (!$isStudent): ?>
        <p><a class="button secondary" href="dashboard.php?view=archive">Archyvas</a></p>
    <?php endif; ?>
    <?php if (!$topics): ?>
        <section class="panel">Temų dar nėra.</section>
    <?php endif; ?>

    <?php foreach ($topics as $topic): ?>
        <?php
        $topicId = (int)$topic['id_Tema'];
        $status = $topic['statusas'];
        $freePlaces = max(0, $topic['maksStudentu'] - $topic['uzimta']);
        ?>
        <section class="panel topic">
            <div>
                <span class="badge"><?= e(status_name($status)) ?></span>
                <h3><?= e($topic['pavadinimas']) ?></h3>
                <?php if ($topic['aprasymas'] !== null && $topic['aprasymas'] !== ''): ?>
                    <p><?= e($topic['aprasymas']) ?></p>
                <?php endif; ?>
                <small>
                    Vadovas: <?= e($topic['vadovas'] ?? 'Dar nepaskirtas') ?> ·
                    Laisvų vietų: <?= $freePlaces ?> iš <?= (int)$topic['maksStudentu'] ?>
                </small>
            </div>
            <div class="actions">
                <?php if ($isSupervisor): ?>
                    <a class="button secondary" href="edit_topic.php?id=<?= $topicId ?>">Redaguoti temą</a>
                <?php endif; ?>
                <?php if ($isSupervisor || $isAdmin): ?>
                    <?php action_button('archive_topic', $topicId, 'Perkelti į archyvą'); ?>
                <?php endif; ?>
                <?php if ($isAdmin && $status === 'Pasiulyta'): ?>
                    <?php if ($topic['fk_vadovo_id'] === null): ?>
                        <form method="post">
                            <input type="hidden" name="action" value="approve_topic">
                            <input type="hidden" name="id" value="<?= $topicId ?>">
                            <label for="supervisor-<?= $topicId ?>">Vadovas</label>
                            <select id="supervisor-<?= $topicId ?>" name="supervisor" required>
                                <option value="">Pasirinkite vadovą</option>
                                <?php foreach ($supervisors as $supervisor): ?>
                                    <option value="<?= (int)$supervisor['id_Naudotojas'] ?>">
                                        <?= e($supervisor['vardas'] . ' ' . $supervisor['pavarde']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <button class="secondary" type="submit">Paskirti vadovą ir patvirtinti</button>
                        </form>
                    <?php else: ?>
                        <?php action_button('approve_topic', $topicId, 'Patvirtinti temą'); ?>
                    <?php endif; ?>
                <?php elseif ($isStudent): ?>
                    <?php if ($status === 'Pasiulyta'): ?>
                        <small>Laukia administratoriaus</small>
                    <?php elseif ($hasActive): ?>
                        <small>Jau turite rezervaciją</small>
                    <?php elseif ($status === 'Patvirtinta' && $freePlaces > 0): ?>
                        <?php action_button('reserve', $topicId, 'Rezervuoti'); ?>
                    <?php else: ?>
                        <small>Laisvų vietų nėra</small>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        </section>
    <?php endforeach; ?>

<?php elseif ($view === 'archive'): ?>
    <h2>Temų archyvas</h2>
    <p><a class="button secondary" href="dashboard.php?view=topics">Grįžti į temų valdymą</a></p>
    <?php if (!$topics): ?>
        <section class="panel">Archyve temų dar nėra.</section>
    <?php endif; ?>
    <?php foreach ($topics as $topic): ?>
        <section class="panel topic">
            <div>
                <h3><?= e($topic['pavadinimas']) ?></h3>
                <p><?= e($topic['aprasymas']) ?></p>
                <small>
                    Vadovas: <?= e($topic['vadovas'] ?? 'Dar nepaskirtas') ?> ·
                    Archyvavimo data: <?= e(substr($topic['archived_at'], 0, 10)) ?>
                </small>
            </div>
            <?php if ($isSupervisor || $isAdmin): ?>
                <div class="actions">
                    <?php action_button('restore_topic', $topic['id_Tema'], 'Atkurti temą'); ?>
                </div>
            <?php endif; ?>
        </section>
    <?php endforeach; ?>

<?php elseif ($view === 'create'): ?>
    <section class="panel">
        <h2><?= e($menu['create']) ?></h2>
        <?php if ($isStudent): ?>
            <p class="muted">Administratorius paskirs temos vadovą ir patvirtins pasiūlymą.</p>
        <?php elseif ($isAdmin): ?>
            <p class="muted">Nauja tema bus iškart matoma studentams.</p>
        <?php else: ?>
            <p class="muted">Pasiūlytą temą prieš rezervavimą turi patvirtinti administratorius.</p>
        <?php endif; ?>
        <form method="post">
            <input type="hidden" name="action" value="create_topic">

            <label for="title">Temos pavadinimas</label>
            <input id="title" name="title" maxlength="255" value="<?= e(input('title')) ?>" required>

            <?php if (!$isStudent): ?>
                <label for="description">Aprašymas</label>
                <textarea id="description" name="description" maxlength="255" required><?= e(input('description')) ?></textarea>

                <label for="capacity">Studentų skaičius</label>
                <input id="capacity" name="capacity" type="number" min="1" max="100" value="<?= e(input('capacity') ?: '1') ?>" required>
            <?php endif; ?>

            <?php if ($isAdmin): ?>
                <label for="supervisor">Vadovas</label>
                <select id="supervisor" name="supervisor" required>
                    <option value="">Pasirinkite vadovą</option>
                    <?php foreach ($supervisors as $supervisor): ?>
                        <?php $supervisorId = (string)$supervisor['id_Naudotojas']; ?>
                        <option value="<?= e($supervisorId) ?>" <?= $selectedSupervisor === $supervisorId ? 'selected' : '' ?>>
                            <?= e($supervisor['vardas'] . ' ' . $supervisor['pavarde']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            <?php endif; ?>
            <button type="submit"><?= $isAdmin ? 'Pridėti temą' : 'Pateikti pasiūlymą' ?></button>
                        <?php if ($isStudent): ?>
                            <br><br>
                            <p>Pasiūlytų temų skaičius: <?= e($siulymai) ?> <p>
                        <?php endif; ?>

        </form>
    </section>

<?php elseif ($view === 'users'): ?>
    <h2>Naudotojai</h2>
    <section class="panel table-wrap">
        <table class="users-table">
            <thead>
                <tr>
                    <th>Vardas ir pavardė</th>
                    <th>El. paštas</th>
                    <th>Teisės</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($accounts as $account): ?>
                    <?php $accountName = $account['vardas'] . ' ' . $account['pavarde']; ?>
                    <tr>
                        <td><?= e($accountName) ?></td>
                        <td><?= e($account['el_pastas']) ?></td>
                        <td>
                            <form method="post" class="role-form">
                                <input type="hidden" name="action" value="change_user_role">
                                <input type="hidden" name="id" value="<?= (int)$account['id_Naudotojas'] ?>">
                                <select name="role" aria-label="Vaidmuo – <?= e($accountName) ?>">
                                    <?php foreach (USER_ROLES as $option): ?>
                                        <option value="<?= e($option) ?>" <?= $option === $account['role'] ? 'selected' : '' ?>>
                                            <?= e($option) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <button type="submit" class="secondary">Išsaugoti</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </section>
<?php endif; ?>

<?php page_end(); ?>

