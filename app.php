<?php
session_start();

require __DIR__ . '/database.php';
$config = require __DIR__ . '/config.php';

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function input($name) {
    $value = $_POST[$name] ?? '';

    if (!is_string($value)) {
        return '';
    }

    return trim($value);
}

function query($sql, $params = []) {
    global $conn;

    if (!$conn) {
        throw new RuntimeException('Duomenų bazė nepasiekiama.');
    }

    $statement = $conn->prepare($sql);
    $statement->execute($params);
    return $statement;
}

function redirect($url) {
    header('Location: ' . $url);
    exit;
}

function flash($text) {
    $_SESSION['flash'] = $text;
}

function status_name($status) {
    $labels = [
        'Pasiulyta' => 'Pasiūlyta',
        'Uzrezervuota' => 'Laukia patvirtinimo',
        'Atsaukta' => 'Atšaukta',
    ];

    return $labels[$status] ?? $status;
}

$user = null;
if ($conn && isset($_SESSION['user_id'])) {
    $statement = query('SELECT * FROM naudotojas WHERE id_Naudotojas = ?', [$_SESSION['user_id']]);
    $account = $statement->fetch();

    if ($account) {
        $user = $account;
    }
}

function page_start($title) {
    global $user, $config, $conn;

    $dashboardLabels = [
        'Administratorius' => 'Administravimas',
        'Vadovas' => 'Vadovo aplinka',
        'Studentas' => 'Studento aplinka',
    ];
    ?>
<!doctype html>
<html lang="lt">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title) ?> | <?= e($config['title']) ?></title>
    <link rel="stylesheet" href="style.css?v=<?= filemtime(__DIR__ . '/style.css') ?>">
</head>
<body>
    <header>
        <div class="bar">
            <a class="brand" href="index.php">Temų sistema</a>
            <nav aria-label="Pagrindinis meniu">
                <a href="index.php">Temų sąrašas</a>
                <?php if ($user): ?>
                    <a href="profilis.php">Mano paskyra</a>
                    <a href="dashboard.php"><?= $dashboardLabels[$user['role']] ?? 'Studento aplinka' ?></a>
                    <span><?= e($user['vardas']) ?> · <?= e($user['role']) ?></span>
                    <form action="logout.php" method="post">
                        <button class="secondary">Atsijungti</button>
                    </form>
                <?php else: ?>
                    <a href="login.php">Prisijungti</a>
                    <a href="registration.php">Registruotis</a>
                <?php endif; ?>
            </nav>
        </div>
    </header>
    <main>
        <?php if (isset($_SESSION['flash'])): ?>
            <div class="notice" role="status"><?= e($_SESSION['flash']) ?></div>
            <?php unset($_SESSION['flash']); ?>
        <?php endif; ?>

        <?php if (!$conn): ?>
            <?php error_box('Duomenų bazė nepasiekiama.'); ?>
        <?php endif; ?>
    <?php
}

function page_end() {
    ?>
        <footer>Temų pasirinkimo sistema · IT projekto prototipas</footer>
    </main>
</body>
</html>
    <?php
}

function error_box($error) {
    if ($error) {
        echo '<div class="error" role="alert">' . e($error) . '</div>';
    }
}
