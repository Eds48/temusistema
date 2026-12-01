<?php
try {
    $conn = new PDO('mysql:host=127.0.0.1;dbname=tinklu_it;charset=utf8mb4', 'root', '', [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
} catch (PDOException $e) {
    $conn = null;
    error_log($e->getMessage());
}