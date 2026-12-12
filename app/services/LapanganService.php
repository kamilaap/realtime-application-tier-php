<?php

require_once __DIR__ . '/../dao/LapanganDAO.php';

class LapanganService
{
    private $lapanganDAO;

    public function __construct($db)
    {
        $this->lapanganDAO = new \LapanganDAO($db);
    }

    public function getAllLapangan()
    {
        return $this->lapanganDAO->getAll();
    }

    public function getJenisOlahraga()
    {
        return $this->lapanganDAO->getJenisOlahragaAll();
    }

    public function getLapanganById($id)
    {
        $this->validateId($id);

        $lapangan = $this->lapanganDAO->getById($id);

        if (!$lapangan) {
            throw new Exception('Data lapangan tidak ditemukan');
        }

        return $lapangan;
    }

    public function createLapangan($data)
    {
        $cleanData = $this->validateLapanganData($data);
        $id = $this->lapanganDAO->create($cleanData);

        return $this->lapanganDAO->getById($id);
    }

    public function updateLapangan($id, $data)
    {
        $this->getLapanganById($id);
        $cleanData = $this->validateLapanganData($data);

        $this->lapanganDAO->update($id, $cleanData);

        return $this->lapanganDAO->getById($id);
    }

    public function deleteLapangan($id)
    {
        $this->getLapanganById($id);

        if (!$this->lapanganDAO->delete($id)) {
            throw new Exception('Lapangan gagal dihapus');
        }

        return true;
    }

    private function validateLapanganData($data)
    {
        $required = ['id_jenis', 'nama_lapangan', 'harga_per_jam', 'lokasi', 'status'];

        foreach ($required as $field) {
            if (!isset($data[$field]) || $data[$field] === '') {
                throw new Exception("Field $field wajib diisi");
            }
        }

        if (!is_numeric($data['id_jenis']) || (int) $data['id_jenis'] <= 0) {
            throw new Exception('Jenis olahraga tidak valid');
        }

        if (!$this->lapanganDAO->jenisOlahragaExists((int) $data['id_jenis'])) {
            throw new Exception('Jenis olahraga tidak ditemukan');
        }

        $harga = (float) $data['harga_per_jam'];

        if (!is_numeric($data['harga_per_jam']) || $harga <= 0) {
            throw new Exception('Harga per jam harus berupa angka positif');
        }

        if (!in_array($data['status'], ['Tersedia', 'Tidak Tersedia', 'Maintenance'], true)) {
            throw new Exception("Status harus 'Tersedia', 'Tidak Tersedia', atau 'Maintenance'");
        }

        return [
            'id_jenis' => (int) $data['id_jenis'],
            'nama_lapangan' => trim($data['nama_lapangan']),
            'harga_per_jam' => $harga,
            'lokasi' => trim($data['lokasi']),
            'deskripsi' => isset($data['deskripsi']) ? trim($data['deskripsi']) : null,
            'status' => $data['status']
        ];
    }

    private function validateId($id)
    {
        if (!is_numeric($id) || (int) $id <= 0) {
            throw new Exception('ID lapangan tidak valid');
        }
    }
}
