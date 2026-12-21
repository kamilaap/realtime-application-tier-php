<?php
date_default_timezone_set('Asia/Jakarta');

require_once __DIR__ . '/../controllers/BookingController.php';
require_once __DIR__ . '/../controllers/PembayaranController.php';
require_once __DIR__ . '/../controllers/PelangganController.php';

/** Router: mencocokkan method + URI ke controller. Mengembalikan true jika URI ditangani. */
class App
{
    private const CONTROLLERS = [
        'booking' => 'BookingController',
        'pembayaran' => 'PembayaranController',
        'pelanggan' => 'PelangganController',
    ];

    private const ROUTES = [
        ['GET',    '#/api/bookings/?$#',                    'booking',    'index'],
        ['POST',   '#/api/bookings/?$#',                    'booking',    'store'],
        ['GET',    '#/api/bookings/availability/?$#',       'booking',    'availability'],
        ['GET',    '#/api/bookings/(\d+)/?$#',              'booking',    'show'],
        ['PUT',    '#/api/bookings/(\d+)/?$#',              'booking',    'update'],
        ['DELETE', '#/api/bookings/(\d+)/?$#',              'booking',    'destroy'],
        ['PUT',    '#/api/bookings/(\d+)/status/?$#',       'booking',    'updateStatus'],
        ['PUT',    '#/api/bookings/(\d+)/cancel/?$#',       'booking',    'cancel'],
        ['GET',    '#/api/bookings/(\d+)/pembayaran/?$#',   'pembayaran', 'ringkasan'],

        ['GET',    '#/api/pembayaran/?$#',                  'pembayaran', 'index'],
        ['POST',   '#/api/pembayaran/?$#',                  'pembayaran', 'store'],
        ['GET',    '#/api/pembayaran/(\d+)/?$#',            'pembayaran', 'show'],
        ['PUT',    '#/api/pembayaran/(\d+)/?$#',            'pembayaran', 'update'],
        ['DELETE', '#/api/pembayaran/(\d+)/?$#',            'pembayaran', 'destroy'],
        ['PUT',    '#/api/pembayaran/(\d+)/verifikasi/?$#', 'pembayaran', 'verifikasi'],
        ['PUT',    '#/api/pembayaran/(\d+)/tolak/?$#',      'pembayaran', 'tolak'],

        ['GET',    '#/api/pelanggan/?$#',                   'pelanggan',  'index'],
        ['POST',   '#/api/pelanggan/?$#',                   'pelanggan',  'store'],
        ['GET',    '#/api/pelanggan/(\d+)/?$#',             'pelanggan',  'show'],
        ['PUT',    '#/api/pelanggan/(\d+)/?$#',             'pelanggan',  'update'],
        ['DELETE', '#/api/pelanggan/(\d+)/?$#',             'pelanggan',  'destroy'],
    ];

    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    public function dispatch(string $method, string $uri): bool
    {
        $pathMatched = false;
        foreach (self::ROUTES as [$m, $pattern, $ctrl, $action]) {
            if (!preg_match($pattern, $uri, $matches)) {
                continue;
            }
            $pathMatched = true;
            if ($m !== $method) {
                continue;
            }
            array_shift($matches);
            $class = self::CONTROLLERS[$ctrl];
            (new $class($this->db))->$action(...$matches);
            return true;
        }

        if ($pathMatched) {
            http_response_code(405);
            echo json_encode(['success' => false, 'message' => 'Method tidak diizinkan']);
            return true;
        }
        return false;
    }
}