<?php
try {
    $conn = new PDO('mysql:host=localhost;dbname=tinklu_it;charset=utf8mb4', 'stud', 'stud', [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
} catch (PDOException $e) {
    $conn = null;
    error_log($e->getMessage());
}