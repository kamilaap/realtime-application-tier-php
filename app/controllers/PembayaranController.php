<?php

require_once __DIR__ . '/../services/PembayaranService.php';
require_once __DIR__ . '/../services/WebSocketService.php';

class PembayaranController
{
    private $pembayaranService;

    public function __construct($db)
    {
        $this->pembayaranService = new \PembayaranService($db);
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

    // Membaca input JSON
    private function getInput()
    {
        $input = json_decode(file_get_contents('php://input'), true);

        if (!is_array($input)) {
            throw new Exception('Format JSON tidak valid');
        }

        return $input;
    }

    // GET: Menampilkan seluruh pembayaran
    public function index()
    {
        try {
            $data = $this->pembayaranService->getAllPembayaran();

            $this->response(
                200,
                'Data pembayaran berhasil diambil',
                $data
            );
        } catch (Exception $e) {
            $this->response(500, $e->getMessage());
        }
    }

    // GET: Menampilkan detail pembayaran
    public function show($id)
    {
        try {
            $data = $this->pembayaranService->getPembayaranById($id);

            $this->response(
                200,
                'Detail pembayaran berhasil diambil',
                $data
            );
        } catch (Exception $e) {
            $status = $e->getMessage() === 'Data pembayaran tidak ditemukan'
                ? 404 : 400;

            $this->response($status, $e->getMessage());
        }
    }

    // POST: Membuat pembayaran
    public function store()
    {
        try {
            $input = $this->getInput();

            $result = $this->pembayaranService->createPembayaran($input);

            \WebSocketService::send('payment.created', [
                'id_pembayaran' => $result['id']
            ]);

            $this->response(
                201,
                'Pembayaran berhasil dibuat',
                $result
            );
        } catch (PDOException $e) {
            $this->response(
                409,
                'Pembayaran gagal dibuat. Periksa kemungkinan data booking sudah memiliki pembayaran.'
            );
        } catch (Exception $e) {
            $this->response(400, $e->getMessage());
        }
    }

    // PUT: Memverifikasi pembayaran
    public function verify($id)
    {
        try {
            $input = $this->getInput();

            $this->pembayaranService->verifyPembayaran($id, $input);

            \WebSocketService::send('payment.verified', [
                'id_pembayaran' => $id
            ]);

            $this->response(
                200,
                'Pembayaran berhasil diverifikasi dan dinyatakan Lunas'
            );
        } catch (Exception $e) {
            $this->response(400, $e->getMessage());
        }
    }

    // PUT: Menolak pembayaran
    public function reject($id)
    {
        try {
            $input = $this->getInput();

            $this->pembayaranService->rejectPembayaran($id, $input);

            \WebSocketService::send('payment.rejected', [
                'id_pembayaran' => $id,
                'catatan' => $input['catatan'] ?? null
            ]);

            $this->response(
                200,
                'Pembayaran berhasil ditolak'
            );
        } catch (Exception $e) {
            $this->response(400, $e->getMessage());
        }
    }

    // GET: Riwayat pembayaran berdasarkan booking
    public function history($idBooking)
    {
        try {
            $data = $this->pembayaranService->getHistoryByBooking(
                $idBooking
            );

            $this->response(
                200,
                'Riwayat pembayaran berhasil diambil',
                $data
            );
        } catch (Exception $e) {
            $status = $e->getMessage() === 'Data booking tidak ditemukan'
                ? 404 : 400;

            $this->response($status, $e->getMessage());
        }
    }
}
