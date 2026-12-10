
<?php

header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

// Database
require_once __DIR__ . '/../app/config/Database.php';

// Controllers
require_once __DIR__ . '/../app/controllers/BookingController.php';
require_once __DIR__ . '/../app/controllers/PembayaranController.php';

// Koneksi database
$database = new \Database();
$db = $database->getConnection();

// Inisialisasi controller
$bookingController = new \BookingController($db);
$pembayaranController = new \PembayaranController($db);

$method = $_SERVER['REQUEST_METHOD'];
$uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);


// ==========================================
// ROUTING BOOKING
// ==========================================

if (preg_match('#/api/bookings/?$#', $uri)) {

    if ($method === 'GET') {
        $bookingController->index();

    } elseif ($method === 'POST') {
        $bookingController->store();

    } else {
        http_response_code(405);
        echo json_encode([
            'success' => false,
            'message' => 'Method tidak diizinkan'
        ]);
    }

} elseif (preg_match('#/api/bookings/([0-9]+)/status/?$#', $uri, $matches)) {

    if ($method === 'PUT') {
        $bookingController->updateStatus($matches[1]);

    } else {
        http_response_code(405);
        echo json_encode([
            'success' => false,
            'message' => 'Method tidak diizinkan'
        ]);
    }

} elseif (preg_match('#/api/bookings/([0-9]+)/?$#', $uri, $matches)) {

    if ($method === 'GET') {
        $bookingController->show($matches[1]);

    } else {
        http_response_code(405);
        echo json_encode([
            'success' => false,
            'message' => 'Method tidak diizinkan'
        ]);
    }


// ==========================================
// ROUTING PEMBAYARAN
// ==========================================

// Riwayat pembayaran berdasarkan booking
} elseif (preg_match('#/api/pembayaran/booking/([0-9]+)/?$#', $uri, $matches)) {

    if ($method === 'GET') {
        $pembayaranController->history($matches[1]);

    } else {
        http_response_code(405);
        echo json_encode([
            'success' => false,
            'message' => 'Method tidak diizinkan'
        ]);
    }

// Verifikasi pembayaran
} elseif (preg_match('#/api/pembayaran/([0-9]+)/verify/?$#', $uri, $matches)) {

    if ($method === 'PUT') {
        $pembayaranController->verify($matches[1]);

    } else {
        http_response_code(405);
        echo json_encode([
            'success' => false,
            'message' => 'Method tidak diizinkan'
        ]);
    }

// Menolak pembayaran
} elseif (preg_match('#/api/pembayaran/([0-9]+)/reject/?$#', $uri, $matches)) {

    if ($method === 'PUT') {
        $pembayaranController->reject($matches[1]);

    } else {
        http_response_code(405);
        echo json_encode([
            'success' => false,
            'message' => 'Method tidak diizinkan'
        ]);
    }

// Seluruh pembayaran
} elseif (preg_match('#/api/pembayaran/?$#', $uri)) {

    if ($method === 'GET') {
        $pembayaranController->index();

    } elseif ($method === 'POST') {
        $pembayaranController->store();

    } else {
        http_response_code(405);
        echo json_encode([
            'success' => false,
            'message' => 'Method tidak diizinkan'
        ]);
    }

// Detail pembayaran
} elseif (preg_match('#/api/pembayaran/([0-9]+)/?$#', $uri, $matches)) {

    if ($method === 'GET') {
        $pembayaranController->show($matches[1]);

    } else {
        http_response_code(405);
        echo json_encode([
            'success' => false,
            'message' => 'Method tidak diizinkan'
        ]);
    }


// ==========================================
// ENDPOINT TIDAK DITEMUKAN
// ==========================================

} else {
    http_response_code(404);
    echo json_encode([
        'success' => false,
        'message' => 'Endpoint tidak ditemukan'
    ]);
}
