<?php

require_once __DIR__ . '/../dao/MaintenanceDAO.php';

class MaintenanceService
{
    private $maintenanceDAO;

    public function __construct($db)
    {
        $this->maintenanceDAO = new \MaintenanceDAO($db);
    }

    public function getAllMaintenance()
    {
        return $this->maintenanceDAO->getAll();
    }

    public function getPrioritas()
    {
        return $this->maintenanceDAO->getPrioritasAll();
    }

    public function getMaintenanceById($id)
    {
        $this->validateId($id);

        $maintenance = $this->maintenanceDAO->getById($id);

        if (!$maintenance) {
            throw new Exception('Data maintenance tidak ditemukan');
        }

        return $maintenance;
    }

    public function createMaintenance($data)
    {
        $cleanData = $this->validateMaintenanceData($data);
        $id = $this->maintenanceDAO->create($cleanData);

        return $this->maintenanceDAO->getById($id);
    }

    public function updateMaintenance($id, $data)
    {
        $this->getMaintenanceById($id);
        $cleanData = $this->validateMaintenanceData($data);

        $this->maintenanceDAO->update($id, $cleanData);

        return $this->maintenanceDAO->getById($id);
    }

    public function updateMaintenanceStatus($id, $status)
    {
        $this->getMaintenanceById($id);
        $this->validateStatus($status);

        $this->maintenanceDAO->updateStatus($id, $status);

        return $this->maintenanceDAO->getById($id);
    }

    public function deleteMaintenance($id)
    {
        $this->getMaintenanceById($id);

        if (!$this->maintenanceDAO->delete($id)) {
            throw new Exception('Maintenance gagal dihapus');
        }

        return true;
    }

    private function validateMaintenanceData($data)
    {
        $required = [
            'id_lapangan',
            'id_prioritas',
            'id_admin',
            'tanggal_maintenance',
            'deskripsi',
            'biaya',
            'status'
        ];

        foreach ($required as $field) {
            if (!isset($data[$field]) || $data[$field] === '') {
                throw new Exception("Field $field wajib diisi");
            }
        }

        foreach (['id_lapangan', 'id_prioritas', 'id_admin'] as $field) {
            if (!is_numeric($data[$field]) || (int) $data[$field] <= 0) {
                throw new Exception("Field $field tidak valid");
            }
        }

        if (!$this->maintenanceDAO->lapanganExists((int) $data['id_lapangan'])) {
            throw new Exception('Lapangan tidak ditemukan');
        }

        if (!$this->maintenanceDAO->prioritasExists((int) $data['id_prioritas'])) {
            throw new Exception('Prioritas maintenance tidak ditemukan');
        }

        if (!$this->maintenanceDAO->adminExists((int) $data['id_admin'])) {
            throw new Exception('Admin tidak ditemukan');
        }

        $tanggal = DateTime::createFromFormat('Y-m-d', $data['tanggal_maintenance']);

        if (!$tanggal || $tanggal->format('Y-m-d') !== $data['tanggal_maintenance']) {
            throw new Exception('Format tanggal harus YYYY-MM-DD');
        }

        if (!is_numeric($data['biaya']) || (float) $data['biaya'] < 0) {
            throw new Exception('Biaya harus berupa angka positif atau nol');
        }

        $this->validateStatus($data['status']);

        return [
            'id_lapangan' => (int) $data['id_lapangan'],
            'id_prioritas' => (int) $data['id_prioritas'],
            'id_admin' => (int) $data['id_admin'],
            'tanggal_maintenance' => $data['tanggal_maintenance'],
            'deskripsi' => trim($data['deskripsi']),
            'biaya' => (float) $data['biaya'],
            'status' => $data['status']
        ];
    }

    private function validateStatus($status)
    {
        $allowed = ['Dijadwalkan', 'Proses', 'Selesai'];

        if (!in_array($status, $allowed, true)) {
            throw new Exception('Status maintenance tidak valid');
        }
    }

    private function validateId($id)
    {
        if (!is_numeric($id) || (int) $id <= 0) {
            throw new Exception('ID maintenance tidak valid');
        }
    }
}
