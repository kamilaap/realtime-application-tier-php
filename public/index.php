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

$database = new \Database();
$db = $database->connect();

$bookingController = new \BookingController($db);

$method = $_SERVER['REQUEST_METHOD'];
$uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);

// Routing Booking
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

} else {
    http_response_code(404);
    echo json_encode([
        'success' => false,
        'message' => 'Endpoint tidak ditemukan'
    ]);
}
