<?php

class Maintenance
{
    private $id;
    private $idLapangan;
    private $idPrioritas;
    private $idAdmin;
    private $tanggalMaintenance;
    private $deskripsi;
    private $biaya;
    private $status;
    private $namaLapangan;
    private $namaPrioritas;
    private $namaAdmin;

    public function __construct($data = [])
    {
        $this->id = $data['id'] ?? null;
        $this->idLapangan = $data['id_lapangan'] ?? null;
        $this->idPrioritas = $data['id_prioritas'] ?? null;
        $this->idAdmin = $data['id_admin'] ?? null;
        $this->tanggalMaintenance = $data['tanggal_maintenance'] ?? null;
        $this->deskripsi = $data['deskripsi'] ?? null;
        $this->biaya = $data['biaya'] ?? 0;
        $this->status = $data['status'] ?? 'Dijadwalkan';
        $this->namaLapangan = $data['nama_lapangan'] ?? null;
        $this->namaPrioritas = $data['nama_prioritas'] ?? null;
        $this->namaAdmin = $data['nama_admin'] ?? null;
    }

    public function getId() { return $this->id; }
    public function getIdLapangan() { return $this->idLapangan; }
    public function getIdPrioritas() { return $this->idPrioritas; }
    public function getIdAdmin() { return $this->idAdmin; }
    public function getTanggalMaintenance() { return $this->tanggalMaintenance; }
    public function getDeskripsi() { return $this->deskripsi; }
    public function getBiaya() { return $this->biaya; }
    public function getStatus() { return $this->status; }
    public function getNamaLapangan() { return $this->namaLapangan; }
    public function getNamaPrioritas() { return $this->namaPrioritas; }
    public function getNamaAdmin() { return $this->namaAdmin; }
}
