<?php

require_once __DIR__ . '/../services/LapanganService.php';

class LapanganController
{
    private $lapanganService;

    public function __construct($db)
    {
        $this->lapanganService = new \LapanganService($db);
    }

    private function response($status, $message, $data = null)
    {
        http_response_code($status);
        echo json_encode([
            'success' => $status >= 200 && $status < 300,
            'message' => $message,
            'data' => $data
        ]);
    }

    public function index()
    {
        try {
            $this->response(200, 'Data lapangan berhasil diambil',
                $this->lapanganService->getAllLapangan());
        } catch (Exception $e) {
            $this->response(500, $e->getMessage());
        }
    }

    public function jenisOlahraga()
    {
        try {
            $this->response(200, 'Data jenis olahraga berhasil diambil',
                $this->lapanganService->getJenisOlahraga());
        } catch (Exception $e) {
            $this->response(500, $e->getMessage());
        }
    }

    public function show($id)
    {
        try {
            $this->response(200, 'Detail lapangan berhasil diambil',
                $this->lapanganService->getLapanganById($id));
        } catch (Exception $e) {
            $status = $e->getMessage() === 'Data lapangan tidak ditemukan' ? 404 : 400;
            $this->response($status, $e->getMessage());
        }
    }

    public function store()
    {
        try {
            $input = json_decode(file_get_contents('php://input'), true);

            if (!is_array($input)) {
                throw new Exception('Format JSON tidak valid');
            }

            $result = $this->lapanganService->createLapangan($input);
            $this->response(201, 'Lapangan berhasil ditambahkan', $result);
        } catch (Exception $e) {
            $this->response(400, $e->getMessage());
        }
    }

    public function update($id)
    {
        try {
            $input = json_decode(file_get_contents('php://input'), true);

            if (!is_array($input)) {
                throw new Exception('Format JSON tidak valid');
            }

            $result = $this->lapanganService->updateLapangan($id, $input);
            $this->response(200, 'Lapangan berhasil diperbarui', $result);
        } catch (Exception $e) {
            $status = $e->getMessage() === 'Data lapangan tidak ditemukan' ? 404 : 400;
            $this->response($status, $e->getMessage());
        }
    }

    public function destroy($id)
    {
        try {
            $this->lapanganService->deleteLapangan($id);
            $this->response(200, 'Lapangan berhasil dihapus');
        } catch (Exception $e) {
            $status = $e->getMessage() === 'Data lapangan tidak ditemukan' ? 404 : 400;
            $this->response($status, $e->getMessage());
        }
    }
}
