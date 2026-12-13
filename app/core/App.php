<?php
class App {
    private $controllers = [
        'bookings' => 'BookingController',
        'pembayaran' => 'PembayaranController',
        'metode-pembayaran' => 'MetodePembayaranController'
    ];

    public function __construct() {
        $url = $this->parseUrl();
        $name = $this->controllers[$url[0] ?? ''] ?? null;
        if (!$name) {
            $this->fail('Endpoint tidak ditemukan', 404);
        }

        $http = $_SERVER['REQUEST_METHOD'];
        $id = isset($url[1]) && ctype_digit($url[1]) ? $url[1] : null;
        $action = $url[2] ?? null;
        $method = null;

        if (count($url) === 1) {
            $method = ['GET' => 'index', 'POST' => 'create'][$http] ?? null;
        } elseif ($name === 'PembayaranController' && $url[1] === 'booking'
                  && ctype_digit($action ?? '')) {
            $method = $http === 'GET' ? 'history' : null;
            $id = $action;
        } elseif ($id !== null && $action === null) {
            $method = ['GET' => 'show', 'PUT' => 'update', 'DELETE' => 'delete'][$http] ?? null;
        } elseif ($id !== null && $http === 'PUT') {
            $method = ['status' => 'updateStatus', 'verify' => 'verify', 'reject' => 'reject'][$action] ?? null;
        }

        if (!$method || !method_exists($name, $method)) {
            $this->fail('Method tidak diizinkan', 405);
        }

        call_user_func_array([new $name(), $method], $id === null ? [] : [$id]);
    }

    // Mendukung Apache (.htaccess) maupun php -S
    private function parseUrl() {
        $path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
        $route = preg_match('#/api/(.*)$#', $path, $m) ? $m[1] : ($_GET['url'] ?? '');
        return explode('/', trim($route, '/'));
    }

    private function fail($message, $code) {
        http_response_code($code);
        echo json_encode(['success' => false, 'message' => $message]);
        exit();
    }
}