<?php
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

try {
    require_once __DIR__ . '/../app/config/Config.php';
    require_once __DIR__ . '/../app/config/Database.php';
    require_once __DIR__ . '/../app/core/Model.php';
    require_once __DIR__ . '/../app/core/Controller.php';
    require_once __DIR__ . '/../app/models/StatusBooking.php';
    require_once __DIR__ . '/../app/models/StatusPembayaran.php';
    require_once __DIR__ . '/../app/models/Booking.php';
    require_once __DIR__ . '/../app/models/Pembayaran.php';
    require_once __DIR__ . '/../app/services/BookingService.php';
    require_once __DIR__ . '/../app/services/PembayaranService.php';
    require_once __DIR__ . '/../app/controllers/BookingController.php';
    require_once __DIR__ . '/../app/controllers/PembayaranController.php';
    require_once __DIR__ . '/../app/models/MetodePembayaran.php';
    require_once __DIR__ . '/../app/services/MetodePembayaranService.php';
    require_once __DIR__ . '/../app/controllers/MetodePembayaranController.php';
    require_once __DIR__ . '/../app/core/App.php';
    
    // Start app
    $app = new App();
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage(),
        'file' => $e->getFile(),
        'line' => $e->getLine()
    ], JSON_PRETTY_PRINT);
} catch (Error $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage(),
        'file' => $e->getFile(),
        'line' => $e->getLine()
    ], JSON_PRETTY_PRINT);
}