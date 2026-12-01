<?php
require __DIR__ . '/app.php';

if (!$user) {
    redirect('login.php');
}

page_start('Mano paskyra');
?>
<section class="panel narrow">
    <h1>Mano paskyra</h1>
    <p><strong>Vardas:</strong> <?= e($user['vardas']) ?></p>
    <p><strong>Pavardė:</strong> <?= e($user['pavarde']) ?></p>
    <p><strong>El. paštas:</strong> <?= e($user['el_pastas']) ?></p>
    <p><strong>Vaidmuo:</strong> <?= e($user['role']) ?></p>
    <p><strong>Registracijos data:</strong> <?= e($user['registracijos_data']) ?></p>
    <a class="button" href="dashboard.php">Atidaryti mano aplinką</a>
</section>
<?php page_end(); ?>
