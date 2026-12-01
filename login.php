<?php
require __DIR__ . '/app.php';

$error = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = input('email');
    $password = $_POST['password'] ?? '';

    try {
        if (!$conn) {
            $error = "Duomenų bazė nepasiekiama.";
        } elseif ($email === '' || !is_string($password) || $password === '') {
            $error = "Įveskite el. paštą ir slaptažodį.";
        } else {
            $sql = 'SELECT id_Naudotojas, slaptazodzio_maisa FROM naudotojas WHERE el_pastas = ?';
            $account = query($sql, [$email])->fetch();

            if ($account && password_verify($password, $account['slaptazodzio_maisa'])) {
                session_regenerate_id(true);

                $_SESSION['user_id'] = $account['id_Naudotojas'];
                flash('Sėkmingai prisijungėte.');
                redirect('index.php');
            }

            $error = "Neteisingas el. paštas arba slaptažodis.";
        }
    } catch (PDOException $e) {
        $error = "Prisijungti nepavyko. Bandykite dar kartą.";
    }
}

page_start("Prisijungimas");
?>

<section class="panel narrow">
    <h1>Prisijungimas</h1>
    <?php error_box($error); ?>

    <form action="login.php" method="POST">
        <label for="email">El. paštas:</label>
        <input id="email" type="email" name="email" required>

        <label for="password">Slaptažodis:</label>
        <input id="password" type="password" name="password"
               minlength="8" required>

        <button type="submit">Prisijungti</button>
    </form>

    <p><a href="registration.php">Registruotis</a></p>
</section>

<?php page_end(); ?>

