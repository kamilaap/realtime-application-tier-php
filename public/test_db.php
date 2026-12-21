<?php

require_once __DIR__ . '/../app/config/Database.php';

try {
    $database = new Database();
    $db = $database->getConnection();

    echo "Koneksi database berhasil!";
} catch (Exception $e) {
    echo "ERROR DATABASE: " . $e->getMessage();
}