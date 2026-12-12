<?php

class Lapangan
{
    private $id;
    private $idJenis;
    private $namaLapangan;
    private $hargaPerJam;
    private $lokasi;
    private $deskripsi;
    private $status;
    private $namaOlahraga;

    public function __construct($data = [])
    {
        $this->id = $data['id'] ?? null;
        $this->idJenis = $data['id_jenis'] ?? null;
        $this->namaLapangan = $data['nama_lapangan'] ?? null;
        $this->hargaPerJam = $data['harga_per_jam'] ?? null;
        $this->lokasi = $data['lokasi'] ?? null;
        $this->deskripsi = $data['deskripsi'] ?? null;
        $this->status = $data['status'] ?? 'Tersedia';
        $this->namaOlahraga = $data['nama_olahraga'] ?? null;
    }

    public function getId() { return $this->id; }
    public function getIdJenis() { return $this->idJenis; }
    public function getNamaLapangan() { return $this->namaLapangan; }
    public function getHargaPerJam() { return $this->hargaPerJam; }
    public function getLokasi() { return $this->lokasi; }
    public function getDeskripsi() { return $this->deskripsi; }
    public function getStatus() { return $this->status; }
    public function getNamaOlahraga() { return $this->namaOlahraga; }
}
