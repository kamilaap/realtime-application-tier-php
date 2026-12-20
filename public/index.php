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
<<<<<<< HEAD

// Controllers
require_once __DIR__ . '/../app/controllers/BookingController.php';
require_once __DIR__ . '/../app/controllers/PembayaranController.php';
require_once __DIR__ . '/../app/controllers/LapanganController.php';
require_once __DIR__ . '/../app/controllers/MaintenanceController.php';
require_once __DIR__ . '/../app/controllers/AuthController.php';
=======
require_once __DIR__ . '/../app/controllers/BookingController.php';
require_once __DIR__ . '/../app/controllers/DashboardController.php';
require_once __DIR__ . '/../app/controllers/LaporanController.php';
>>>>>>> 5386bc4 (Perapihan Back-End)

// Koneksi database
$database = new \Database();
$db = $database->getConnection();

// Inisialisasi controller
$bookingController = new \BookingController($db);
<<<<<<< HEAD
$pembayaranController = new \PembayaranController($db);
$lapanganController = new \LapanganController($db);
$maintenanceController = new \MaintenanceController($db);
$authController = new \AuthController($db);
=======
$dashboardController = new \DashboardController();
$laporanController = new \LaporanController();
>>>>>>> 5386bc4 (Perapihan Back-End)

$method = $_SERVER['REQUEST_METHOD'];
$uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);

<<<<<<< HEAD

// ==========================================
// ROUTING AUTH
// ==========================================

if (preg_match('#/api/login/?$#', $uri)) {

    if ($method === 'POST') {
        $authController->login();
    } else {
        http_response_code(405);
        echo json_encode(['success' => false, 'message' => 'Method tidak diizinkan']);
    }

} elseif (preg_match('#/api/logout/?$#', $uri)) {

    if ($method === 'POST') {
        $authController->logout();
    } else {
        http_response_code(405);
        echo json_encode(['success' => false, 'message' => 'Method tidak diizinkan']);
    }

// ==========================================
// ROUTING BOOKING
// ==========================================

=======
// Routing Dashboard
if (preg_match('#/api/dashboard/?$#', $uri)) {

    if ($method === 'GET') {
        echo json_encode($dashboardController->index($_GET));
    } else {
        http_response_code(405);
        echo json_encode([
            'success' => false,
            'message' => 'Method tidak diizinkan'
        ]);
    }

// Routing Laporan
} elseif (preg_match('#/api/laporan/?$#', $uri)) {

    if ($method === 'GET') {
        echo json_encode($laporanController->index($_GET));
    } else {
        http_response_code(405);
        echo json_encode([
            'success' => false,
            'message' => 'Method tidak diizinkan'
        ]);
    }

// Routing Booking
>>>>>>> 5386bc4 (Perapihan Back-End)
} elseif (preg_match('#/api/bookings/?$#', $uri)) {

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

} elseif (preg_match('#/api/jenis-olahraga/?$#', $uri)) {

    if ($method === 'GET') {
        $lapanganController->jenisOlahraga();
    } else {
        http_response_code(405);
        echo json_encode([
            'success' => false, 
            'message' => 'Method tidak diizinkan'
        ]);
    }

} elseif (preg_match('#/api/lapangan/?$#', $uri)) {

    if ($method === 'GET') {
        $lapanganController->index();
    } elseif ($method === 'POST') {
        $lapanganController->store();
    } else {
        http_response_code(405);
        echo json_encode([
            'success' => false, 
            'message' => 'Method tidak diizinkan'
        ]);
    }

} elseif (preg_match('#/api/lapangan/([0-9]+)/?$#', $uri, $matches)) {

    if ($method === 'GET') {
        $lapanganController->show($matches[1]);
    } elseif ($method === 'PUT') {
        $lapanganController->update($matches[1]);
    } elseif ($method === 'DELETE') {
        $lapanganController->destroy($matches[1]);
    } else {
        http_response_code(405);
        echo json_encode(['success' => false, 'message' => 'Method tidak diizinkan']);
    }

} elseif (preg_match('#/api/prioritas-maintenance/?$#', $uri)) {

    if ($method === 'GET') {
        $maintenanceController->prioritas();
    } else {
        http_response_code(405);
        echo json_encode(['success' => false, 'message' => 'Method tidak diizinkan']);
    }

} elseif (preg_match('#/api/maintenance/?$#', $uri)) {

    if ($method === 'GET') {
        $maintenanceController->index();
    } elseif ($method === 'POST') {
        $maintenanceController->store();
    } else {
        http_response_code(405);
        echo json_encode(['success' => false, 'message' => 'Method tidak diizinkan']);
    }

} elseif (preg_match('#/api/maintenance/([0-9]+)/status/?$#', $uri, $matches)) {

    if ($method === 'PUT') {
        $maintenanceController->updateStatus($matches[1]);
    } else {
        http_response_code(405);
        echo json_encode(['success' => false, 'message' => 'Method tidak diizinkan']);
    }

} elseif (preg_match('#/api/maintenance/([0-9]+)/?$#', $uri, $matches)) {

    if ($method === 'GET') {
        $maintenanceController->show($matches[1]);
    } elseif ($method === 'PUT') {
        $maintenanceController->update($matches[1]);
    } elseif ($method === 'DELETE') {
        $maintenanceController->destroy($matches[1]);
    } else {
        http_response_code(405);
        echo json_encode(['success' => false, 'message' => 'Method tidak diizinkan']);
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