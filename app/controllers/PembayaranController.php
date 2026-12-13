<?php


class PembayaranController extends Controller
{
    private $pembayaranService;

    public function __construct()
    {
        $db = (new Database())->getConnection();
        $this->pembayaranService = new PembayaranService($db);
    }

    // GET: Menampilkan seluruh pembayaran
    public function index()
    {
        try {
            $data = $this->pembayaranService->getAllPembayaran();

            $this->success($data, 'Data pembayaran berhasil diambil');
        } catch (Exception $e) {
            $this->error($e->getMessage(), 500);
        }
    }

    // GET: Menampilkan detail pembayaran
    public function show($id)
    {
        try {
            $data = $this->pembayaranService->getPembayaranById($id);

            $this->success($data, 'Detail pembayaran berhasil diambil');
        } catch (Exception $e) {
            $status = $e->getMessage() === 'Data pembayaran tidak ditemukan'
                ? 404 : 400;

            $this->error($e->getMessage(), $status);
        }
    }

    // POST: Membuat pembayaran
    public function create()
    {
        try {
            $input = $this->getJsonInput();

            $result = $this->pembayaranService->createPembayaran($input);


            $this->success($result, 'Pembayaran berhasil dibuat', 201);
        } catch (Exception $e) {
            $this->error($e->getMessage(), 400);
        }
    }

    // PUT: Memverifikasi pembayaran
    public function verify($id)
    {
        try {
            $input = $this->getJsonInput();

            $this->pembayaranService->verifyPembayaran($id, $input);


            $this->success(null, 'Pembayaran berhasil diverifikasi dan dinyatakan Lunas');
        } catch (Exception $e) {
            $this->error($e->getMessage(), 400);
        }
    }

    // PUT: Menolak pembayaran
    public function reject($id)
    {
        try {
            $input = $this->getJsonInput();

            $this->pembayaranService->rejectPembayaran($id, $input);


            $this->success(null, 'Pembayaran berhasil ditolak');
        } catch (Exception $e) {
            $this->error($e->getMessage(), 400);
        }
    }

    // PUT: Mengedit pembayaran
    public function update($id)
    {
        try {
            $this->pembayaranService->updatePembayaran($id, $this->getJsonInput());
            $this->success(null, 'Pembayaran berhasil diperbarui');
        } catch (Exception $e) {
            $this->error($e->getMessage(), 400);
        }
    }

    // GET: Riwayat pembayaran berdasarkan booking
    public function history($idBooking)
    {
        try {
            $data = $this->pembayaranService->getHistoryByBooking(
                $idBooking
            );

            $this->success($data, 'Riwayat pembayaran berhasil diambil');
        } catch (Exception $e) {
            $status = $e->getMessage() === 'Data booking tidak ditemukan'
                ? 404 : 400;

            $this->error($e->getMessage(), $status);
        }
    }
}