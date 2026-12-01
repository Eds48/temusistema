<?php
require "app.php";

$error = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $name = input('name');
    $surname = input('surname');
    $email = input('email');
    $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';

    try {
        if (!$conn) {
            $error = "Duomenų bazė nepasiekiama.";
        } 
        elseif ($name == "" || $surname == "" || $email == "" || $password == "") {
            $error = "Užpildykite visus laukus.";
        } 
        elseif (mb_strlen($name) > 100 || mb_strlen($surname) > 100) {
            $error = "Vardas ir pavardė negali viršyti 100 simbolių.";
        } 
        elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 255) {
            $error = "Įveskite galiojantį el. pašto adresą.";
        } 
        elseif (mb_strlen($password) < 8 || strlen($password) > 72) {
            $error = "Slaptažodis turi turėti bent 8 simbolius ir neviršyti 72 baitų.";
        } else {
            $sql = "SELECT id_Naudotojas FROM naudotojas WHERE el_pastas = ?";
            $stmt = query($sql, [$email]);

            if ($stmt->fetch()) {
                $error = "Šis el. pašto adresas jau užregistruotas.";
            } 
            else {
                $hashedpassword = password_hash($password, PASSWORD_DEFAULT);

                $sql = "INSERT INTO naudotojas
                        (vardas, pavarde, el_pastas, slaptazodzio_maisa, registracijos_data, role)
                        VALUES (?, ?, ?, ?, CURDATE(), 'Studentas')";

                query($sql, [$name, $surname, $email, $hashedpassword]);

                $_SESSION['flash'] = "Registracija sėkminga. Dabar galite prisijungti.";
                header("Location: login.php");
                exit;
            }
        }
    } catch (PDOException $e) {
        $error = "Registracija nepavyko. El. paštas gali būti jau naudojamas.";
    }
}

page_start("Registracija");
?>

<section class="panel narrow">
    <h1>Registracija</h1>
    <?php error_box($error); ?>

    <form action="registration.php" method="POST">
        <label for="name">Vardas:</label>
        <input id="name" type="text" name="name" maxlength="100" required>

        <label for="surname">Pavardė:</label>
        <input id="surname" type="text" name="surname" maxlength="100" required>

        <label for="email">El. paštas:</label>
        <input id="email" type="email" name="email" maxlength="255" required>

        <label for="password">Slaptažodis:</label>
        <input id="password" type="password" name="password"
               minlength="8" required>

        <button type="submit">Registruotis</button>
    </form>

    <p><a href="login.php">Prisijungti</a></p>
</section>

<?php page_end(); ?>

