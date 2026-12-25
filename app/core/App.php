<?php

declare(strict_types=1);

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

    /** Membuat instance controller sesuai nama route. */
    private function controller(string $name)
    {
        return match ($name) {
            'auth' => new AuthController($this->db),
            'booking' => new BookingController($this->db),
            'pembayaran' => new PembayaranController($this->db),
            'pelanggan' => new PelangganController($this->db),
            'dashboard' => new DashboardController(),
            'laporan' => new LaporanController(),
            'lapangan' => new LapanganController($this->db),
            'maintenance' => new MaintenanceController($this->db),
            default => throw new RuntimeException('Controller tidak ditemukan: ' . $name),
        };
    }

    /** Daftar seluruh endpoint API. */
    private const ROUTES = [
        // AUTH
        ['POST', '#^/api/login/?$#', 'auth', 'login'],
        ['POST', '#^/api/logout/?$#', 'auth', 'logout'],

        // DASHBOARD & LAPORAN
        ['GET', '#^/api/dashboard/?$#', 'dashboard', 'index'],
        ['GET', '#^/api/laporan/?$#', 'laporan', 'index'],

        // BOOKING
        ['GET', '#^/api/bookings/?$#', 'booking', 'index'],
        ['POST', '#^/api/bookings/?$#', 'booking', 'store'],
        ['GET', '#^/api/bookings/availability/?$#', 'booking', 'availability'],
        ['GET', '#^/api/bookings/(\d+)/pembayaran/?$#', 'pembayaran', 'ringkasan'],
        ['PUT', '#^/api/bookings/(\d+)/status/?$#', 'booking', 'updateStatus'],
        ['PUT', '#^/api/bookings/(\d+)/cancel/?$#', 'booking', 'cancel'],
        ['GET', '#^/api/bookings/(\d+)/?$#', 'booking', 'show'],
        ['PUT', '#^/api/bookings/(\d+)/?$#', 'booking', 'update'],
        ['DELETE', '#^/api/bookings/(\d+)/?$#', 'booking', 'destroy'],

        // PEMBAYARAN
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

        // PELANGGAN
        ['GET', '#^/api/pelanggan/?$#', 'pelanggan', 'index'],
        ['POST', '#^/api/pelanggan/?$#', 'pelanggan', 'store'],
        ['GET', '#^/api/pelanggan/(\d+)/?$#', 'pelanggan', 'show'],
        ['PUT', '#^/api/pelanggan/(\d+)/?$#', 'pelanggan', 'update'],
        ['DELETE', '#^/api/pelanggan/(\d+)/?$#', 'pelanggan', 'destroy'],

        // JENIS OLAHRAGA
        ['GET', '#^/api/jenis-olahraga/?$#', 'lapangan', 'jenisOlahraga'],

        // LAPANGAN
        ['GET', '#^/api/lapangan/?$#', 'lapangan', 'index'],
        ['POST', '#^/api/lapangan/?$#', 'lapangan', 'store'],
        ['GET', '#^/api/lapangan/(\d+)/?$#', 'lapangan', 'show'],
        ['PUT', '#^/api/lapangan/(\d+)/?$#', 'lapangan', 'update'],
        ['DELETE', '#^/api/lapangan/(\d+)/?$#', 'lapangan', 'destroy'],

        // MAINTENANCE
        ['GET', '#^/api/prioritas-maintenance/?$#', 'maintenance', 'prioritas'],
        ['GET', '#^/api/maintenance/?$#', 'maintenance', 'index'],
        ['POST', '#^/api/maintenance/?$#', 'maintenance', 'store'],
        ['PUT', '#^/api/maintenance/(\d+)/status/?$#', 'maintenance', 'updateStatus'],
        ['GET', '#^/api/maintenance/(\d+)/?$#', 'maintenance', 'show'],
        ['PUT', '#^/api/maintenance/(\d+)/?$#', 'maintenance', 'update'],
        ['DELETE', '#^/api/maintenance/(\d+)/?$#', 'maintenance', 'destroy'],
    ];

    /** Menjalankan routing API. */
    public function dispatch(string $method, string $uri): bool
    {
        $method = strtoupper($method);
        $path = parse_url($uri, PHP_URL_PATH);

        if (!is_string($path)) {
            return false;
        }

        $pathMatched = false;

        foreach (self::ROUTES as [$routeMethod, $pattern, $controllerName, $action]) {
            if (!preg_match($pattern, $path, $matches)) {
                continue;
            }

            $pathMatched = true;

            if ($routeMethod !== $method) {
                continue;
            }

            // Login adalah satu-satunya endpoint yang tidak membutuhkan session.
            if (
                !($controllerName === 'auth' && $action === 'login')
                && empty($_SESSION['user_id'])
            ) {
                http_response_code(401);
                header('Content-Type: application/json; charset=utf-8');
                echo json_encode([
                    'success' => false,
                    'message' => 'Silakan login terlebih dahulu',
                    'data' => null,
                ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                return true;
            }

            // Buang hasil regex penuh; sisakan parameter seperti ID.
            array_shift($matches);

            try {
                $controller = $this->controller($controllerName);

                // Dashboard dan laporan menerima filter melalui query string.
                // Contoh laporan: /api/laporan?start_date=2025-12-01&end_date=2025-12-31
                if (
                    in_array($controllerName, ['dashboard', 'laporan'], true)
                    && $action === 'index'
                ) {
                    $result = $controller->$action($_GET);
                } else {
                    $result = $controller->$action(...$matches);
                }

                if (is_array($result)) {
                    header('Content-Type: application/json; charset=utf-8');
                    echo json_encode(
                        $result,
                        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
                    );
                }

                return true;
            } catch (Throwable $e) {
                error_log('[BOOGOR][DISPATCH] ' . $e->getMessage());
                http_response_code(500);
                header('Content-Type: application/json; charset=utf-8');
                echo json_encode([
                    'success' => false,
                    'message' => 'Terjadi kesalahan saat memproses request',
                    'data' => null,
                ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                return true;
            }
        }

        if ($pathMatched) {
            http_response_code(405);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode([
                'success' => false,
                'message' => 'Method tidak diizinkan',
                'data' => null,
            ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            return true;
        }

        return false;
    }
}
