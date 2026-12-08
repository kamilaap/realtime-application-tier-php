<?php

require_once __DIR__ . '/../services/LaporanService.php';

class LaporanController
{
    private LaporanService $service;

    public function __construct(?LaporanService $service = null)
    {
        $this->service = $service ?? new LaporanService();
    }

    public function index(array $query = []): array
    {
        try {
            $startDate = isset($query['start_date']) ? (string) $query['start_date'] : null;
            $endDate = isset($query['end_date']) ? (string) $query['end_date'] : null;

            $data = $this->service->getLaporan($startDate, $endDate);

            return [
                'success' => true,
                'message' => 'Data laporan berhasil dimuat.',
                'data' => $data,
            ];
        } catch (InvalidArgumentException $e) {
            http_response_code(400);
            return [
                'success' => false,
                'message' => $e->getMessage(),
                'data' => null,
            ];
        } catch (Throwable $e) {
            http_response_code(500);
            return [
                'success' => false,
                'message' => 'Terjadi kesalahan saat memuat data laporan: ' . $e->getMessage(),
                'data' => null,
            ];
        }
    }
}