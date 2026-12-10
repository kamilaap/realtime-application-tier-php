<?php

require_once __DIR__ . '/../services/BookingService.php';
require_once __DIR__ . '/../services/WebSocketService.php';

class BookingController
{
    private $bookingService;

    public function __construct($db)
    {
        $this->bookingService = new \BookingService($db);
    }

    // Mengirim response JSON
    private function response($status, $message, $data = null)
    {
        http_response_code($status);

        echo json_encode([
            'success' => $status >= 200 && $status < 300,
            'message' => $message,
            'data' => $data
        ]);
    }

    // GET: Menampilkan seluruh booking
    public function index()
    {
        try {
            $data = $this->bookingService->getAllBooking();

            $this->response(200, 'Data booking berhasil diambil', $data);
        } catch (Exception $e) {
            $this->response(500, $e->getMessage());
        }
    }

    // GET: Menampilkan detail booking
    public function show($id)
    {
        try {
            $data = $this->bookingService->getBookingById($id);

            $this->response(200, 'Detail booking berhasil diambil', $data);
        } catch (Exception $e) {
            $status = $e->getMessage() === 'Data booking tidak ditemukan'
                ? 404 : 400;

            $this->response($status, $e->getMessage());
        }
    }

    // POST: Membuat booking baru
    public function store()
    {
        try {
            $input = json_decode(file_get_contents('php://input'), true);

            if (!is_array($input)) {
                throw new Exception('Format JSON tidak valid');
            }

            $result = $this->bookingService->createBooking($input);

            // Kirim notifikasi WebSocket setelah booking berhasil dibuat
            \WebSocketService::send('booking.created', [
                'id_booking' => $result['id'],
                'kode_booking' => $result['kode_booking']
            ]);

            $this->response(201, 'Booking berhasil dibuat', $result);
        } catch (Exception $e) {
            $this->response(400, $e->getMessage());
        }
    }

    // PUT: Mengubah status booking
    public function updateStatus($id)
    {
        try {
            $input = json_decode(file_get_contents('php://input'), true);

            if (!is_array($input) || !isset($input['id_status'])) {
                throw new Exception('ID status wajib diisi');
            }

            $this->bookingService->updateBookingStatus(
                $id,
                $input['id_status']
            );

            $this->response(200, 'Status booking berhasil diperbarui');
        } catch (Exception $e) {
            $this->response(400, $e->getMessage());
        }
    }
}
