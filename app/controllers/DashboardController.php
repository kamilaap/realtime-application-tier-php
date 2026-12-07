<?php

require_once __DIR__ . '/../services/DashboardService.php';

class DashboardController
{
    private DashboardService $service;

    public function __construct(?DashboardService $service = null)
    {
        $this->service = $service ?? new DashboardService();
    }

    public function index(array $query = []): array
    {
        try {
            $tanggal = isset($query['tanggal']) ? (string) $query['tanggal'] : null;
            $limit = isset($query['limit']) ? (int) $query['limit'] : 5;

            $summary = $this->service->getRingkasan($tanggal, $limit);

            return [
                'success' => true,
                'message' => 'Data dashboard berhasil dimuat.',
                'data' => $summary->toArray(),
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
                'message' => 'Terjadi kesalahan saat memuat data dashboard: ' . $e->getMessage(),
                'data' => null,
            ];
        }
    }
}