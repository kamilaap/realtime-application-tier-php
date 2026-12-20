<?php

header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

require_once __DIR__ . '/../app/config/Database.php';
require_once __DIR__ . '/../app/controllers/BookingController.php';
require_once __DIR__ . '/../app/controllers/DashboardController.php';
require_once __DIR__ . '/../app/controllers/LaporanController.php';

$database = new \Database();
$db = $database->getConnection();

$bookingController = new \BookingController($db);
$dashboardController = new \DashboardController();
$laporanController = new \LaporanController();

$method = $_SERVER['REQUEST_METHOD'];
$uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);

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

} else {
    http_response_code(404);
    echo json_encode([
        'success' => false,
        'message' => 'Endpoint tidak ditemukan'
    ]);
}