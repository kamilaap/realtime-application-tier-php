<?php

require_once __DIR__ . '/../services/MaintenanceService.php';
require_once __DIR__ . '/../services/WebSocketService.php';

class MaintenanceController
{
    private $maintenanceService;
    private WebSocketService $webSocket;

    public function __construct($db)
    {
        $this->maintenanceService = new \MaintenanceService($db);
        $this->webSocket = new WebSocketService();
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
            $this->response(200, 'Data maintenance berhasil diambil',
                $this->maintenanceService->getAllMaintenance());
        } catch (Exception $e) {
            $this->response(500, $e->getMessage());
        }
    }

    public function prioritas()
    {
        try {
            $this->response(200, 'Data prioritas maintenance berhasil diambil',
                $this->maintenanceService->getPrioritas());
        } catch (Exception $e) {
            $this->response(500, $e->getMessage());
        }
    }

    public function show($id)
    {
        try {
            $this->response(200, 'Detail maintenance berhasil diambil',
                $this->maintenanceService->getMaintenanceById($id));
        } catch (Exception $e) {
            $status = $e->getMessage() === 'Data maintenance tidak ditemukan' ? 404 : 400;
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

            $result = $this->maintenanceService->createMaintenance($input);

            $this->webSocket->emit('maintenance.created', [
                'id' => $result['id'],
                'status' => $result['status']
            ]);

            $this->response(201, 'Maintenance berhasil dijadwalkan', $result);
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

            $result = $this->maintenanceService->updateMaintenance($id, $input);

            $this->webSocket->emit('maintenance.updated', [
                'id' => $result['id'],
                'status' => $result['status']
            ]);

            $this->response(200, 'Maintenance berhasil diperbarui', $result);
        } catch (Exception $e) {
            $status = $e->getMessage() === 'Data maintenance tidak ditemukan' ? 404 : 400;
            $this->response($status, $e->getMessage());
        }
    }

    public function updateStatus($id)
    {
        try {
            $input = json_decode(file_get_contents('php://input'), true);

            if (!is_array($input) || !isset($input['status'])) {
                throw new Exception('Status wajib diisi');
            }

            $result = $this->maintenanceService
                ->updateMaintenanceStatus($id, $input['status']);

            $this->webSocket->emit('maintenance.status_updated', [
                'id' => $result['id'],
                'status' => $result['status']
            ]);

            $this->response(200, 'Status maintenance berhasil diperbarui', $result);
        } catch (Exception $e) {
            $status = $e->getMessage() === 'Data maintenance tidak ditemukan' ? 404 : 400;
            $this->response($status, $e->getMessage());
        }
    }

    public function destroy($id)
    {
        try {
            $this->maintenanceService->deleteMaintenance($id);
            $this->webSocket->emit('maintenance.deleted', ['id' => (int) $id]);
            $this->response(200, 'Maintenance berhasil dihapus');
        } catch (Exception $e) {
            $status = $e->getMessage() === 'Data maintenance tidak ditemukan' ? 404 : 400;
            $this->response($status, $e->getMessage());
        }
    }
}
