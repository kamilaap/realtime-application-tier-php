<?php

require_once __DIR__ . '/app/config/Config.php';
require_once __DIR__ . '/app/config/Database.php';

header("Content-Type: application/json");

try {
    $database = new \Database();
    $db = $database->getConnection();

    $stmt = $db->query("SELECT DATABASE() AS database_name");
    $result = $stmt->fetch();

    echo json_encode([
        "success" => true,
        "message" => "Koneksi database berhasil!",
        "database" => $result["database_name"]
    ], JSON_PRETTY_PRINT);

} catch (Exception $e) {
    http_response_code(500);

    echo json_encode([
        "success" => false,
        "message" => $e->getMessage()
    ], JSON_PRETTY_PRINT);
}