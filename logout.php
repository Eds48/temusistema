<?php
require __DIR__ . '/app.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('index.php');
}

unset($_SESSION['user_id']);
session_regenerate_id(true);
flash('Sėkmingai atsijungėte.');
redirect('index.php');