<?php

date_default_timezone_set('Asia/Jakarta');

require_once __DIR__ . '/../controllers/AuthController.php';
require_once __DIR__ . '/../controllers/BookingController.php';
require_once __DIR__ . '/../controllers/PembayaranController.php';
require_once __DIR__ . '/../controllers/PelangganController.php';
require_once __DIR__ . '/../controllers/DashboardController.php';
require_once __DIR__ . '/../controllers/LaporanController.php';
require_once __DIR__ . '/../controllers/LapanganController.php';
require_once __DIR__ . '/../controllers/MaintenanceController.php';

class App
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    /**
     * Membuat instance controller.
     */
    private function controller(string $name)
    {
        switch ($name) {
            case 'auth':
                return new AuthController($this->db);

            case 'booking':
                return new BookingController($this->db);

            case 'pembayaran':
                return new PembayaranController($this->db);

            case 'pelanggan':
                return new PelangganController($this->db);

            case 'dashboard':
                return new DashboardController();

            case 'laporan':
                return new LaporanController();

            case 'lapangan':
                return new LapanganController($this->db);

            case 'maintenance':
                return new MaintenanceController($this->db);

            default:
                throw new RuntimeException(
                    'Controller tidak ditemukan'
                );
        }
    }

    /**
     * Daftar seluruh endpoint API.
     */
    private const ROUTES = [

        // ==========================================
        // AUTH
        // ==========================================

        ['POST', '#^/api/login/?$#', 'auth', 'login'],
        ['POST', '#^/api/logout/?$#', 'auth', 'logout'],


        // ==========================================
        // DASHBOARD
        // ==========================================

        ['GET', '#^/api/dashboard/?$#', 'dashboard', 'index'],


        // ==========================================
        // LAPORAN
        // ==========================================

        ['GET', '#^/api/laporan/?$#', 'laporan', 'index'],


        // ==========================================
        // BOOKING
        // ==========================================

        ['GET', '#^/api/bookings/?$#', 'booking', 'index'],
        ['POST', '#^/api/bookings/?$#', 'booking', 'store'],

        ['GET', '#^/api/bookings/availability/?$#', 'booking', 'availability'],

        ['GET', '#^/api/bookings/(\d+)/pembayaran/?$#', 'pembayaran', 'ringkasan'],

        ['PUT', '#^/api/bookings/(\d+)/status/?$#', 'booking', 'updateStatus'],
        ['PUT', '#^/api/bookings/(\d+)/cancel/?$#', 'booking', 'cancel'],

        ['GET', '#^/api/bookings/(\d+)/?$#', 'booking', 'show'],
        ['PUT', '#^/api/bookings/(\d+)/?$#', 'booking', 'update'],
        ['DELETE', '#^/api/bookings/(\d+)/?$#', 'booking', 'destroy'],


        // ==========================================
        // PEMBAYARAN
        // ==========================================

        ['GET', '#^/api/pembayaran/?$#', 'pembayaran', 'index'],
        ['POST', '#^/api/pembayaran/?$#', 'pembayaran', 'store'],

        ['GET', '#^/api/pembayaran/booking/(\d+)/?$#', 'pembayaran', 'ringkasan'],

        ['PUT', '#^/api/pembayaran/(\d+)/verifikasi/?$#', 'pembayaran', 'verifikasi'],
        ['PUT', '#^/api/pembayaran/(\d+)/verify/?$#', 'pembayaran', 'verifikasi'],

        ['PUT', '#^/api/pembayaran/(\d+)/tolak/?$#', 'pembayaran', 'tolak'],
        ['PUT', '#^/api/pembayaran/(\d+)/reject/?$#', 'pembayaran', 'tolak'],

        ['GET', '#^/api/pembayaran/(\d+)/?$#', 'pembayaran', 'show'],
        ['PUT', '#^/api/pembayaran/(\d+)/?$#', 'pembayaran', 'update'],
        ['DELETE', '#^/api/pembayaran/(\d+)/?$#', 'pembayaran', 'destroy'],


        // ==========================================
        // PELANGGAN
        // ==========================================

        ['GET', '#^/api/pelanggan/?$#', 'pelanggan', 'index'],
        ['POST', '#^/api/pelanggan/?$#', 'pelanggan', 'store'],

        ['GET', '#^/api/pelanggan/(\d+)/?$#', 'pelanggan', 'show'],
        ['PUT', '#^/api/pelanggan/(\d+)/?$#', 'pelanggan', 'update'],
        ['DELETE', '#^/api/pelanggan/(\d+)/?$#', 'pelanggan', 'destroy'],


        // ==========================================
        // JENIS OLAHRAGA
        // ==========================================

        ['GET', '#^/api/jenis-olahraga/?$#', 'lapangan', 'jenisOlahraga'],


        // ==========================================
        // LAPANGAN
        // ==========================================

        ['GET', '#^/api/lapangan/?$#', 'lapangan', 'index'],
        ['POST', '#^/api/lapangan/?$#', 'lapangan', 'store'],

        ['GET', '#^/api/lapangan/(\d+)/?$#', 'lapangan', 'show'],
        ['PUT', '#^/api/lapangan/(\d+)/?$#', 'lapangan', 'update'],
        ['DELETE', '#^/api/lapangan/(\d+)/?$#', 'lapangan', 'destroy'],


        // ==========================================
        // PRIORITAS MAINTENANCE
        // ==========================================

        ['GET', '#^/api/prioritas-maintenance/?$#', 'maintenance', 'prioritas'],


        // ==========================================
        // MAINTENANCE
        // ==========================================

        ['GET', '#^/api/maintenance/?$#', 'maintenance', 'index'],
        ['POST', '#^/api/maintenance/?$#', 'maintenance', 'store'],

        ['PUT', '#^/api/maintenance/(\d+)/status/?$#', 'maintenance', 'updateStatus'],

        ['GET', '#^/api/maintenance/(\d+)/?$#', 'maintenance', 'show'],
        ['PUT', '#^/api/maintenance/(\d+)/?$#', 'maintenance', 'update'],
        ['DELETE', '#^/api/maintenance/(\d+)/?$#', 'maintenance', 'destroy'],
    ];

    /**
     * Menjalankan routing API.
     */
    public function dispatch(string $method, string $uri): bool
    {
        $method = strtoupper($method);

        // Ambil path tanpa query string.
        $path = parse_url($uri, PHP_URL_PATH);

        if (!is_string($path)) {
            return false;
        }

        $pathMatched = false;

        foreach (self::ROUTES as [
            $routeMethod,
            $pattern,
            $controllerName,
            $action
        ]) {

            if (!preg_match($pattern, $path, $matches)) {
                continue;
            }

            $pathMatched = true;

            if ($routeMethod !== $method) {
                continue;
            }

            // Login tidak memerlukan session sebelumnya.
            if (
                !($controllerName === 'auth' && $action === 'login')
                && empty($_SESSION['user_id'])
            ) {
                http_response_code(401);

                echo json_encode([
                    'success' => false,
                    'message' => 'Silakan login terlebih dahulu',
                    'data' => null
                ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

                return true;
            }

            // Hapus elemen pertama hasil regex.
            array_shift($matches);

            $controller = $this->controller($controllerName);

            $result = $controller->$action(...$matches);

            if (is_array($result)) {
                echo json_encode(
                    $result,
                    JSON_UNESCAPED_UNICODE
                    | JSON_UNESCAPED_SLASHES
                );
            }

            return true;
        }

        // Path tersedia, tetapi HTTP method tidak sesuai.
        if ($pathMatched) {
            http_response_code(405);

            echo json_encode([
                'success' => false,
                'message' => 'Method tidak diizinkan',
                'data' => null
            ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

            return true;
        }

        return false;
    }
}