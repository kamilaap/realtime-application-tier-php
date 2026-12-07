<?php

class Booking
{
    private $id;
    private $kodeBooking;
    private $idPelanggan;
    private $idLapangan;
    private $idAdmin;
    private $idStatus;
    private $tanggalMain;
    private $jamMulai;
    private $jamSelesai;
    private $durasi;
    private $hargaPerJam;
    private $totalHarga;
    private $catatan;

    public function __construct(
        $idPelanggan = null,
        $idLapangan = null,
        $tanggalMain = null,
        $jamMulai = null,
        $jamSelesai = null,
        $durasi = null,
        $hargaPerJam = null,
        $catatan = null
    ) {
        $this->idPelanggan = $idPelanggan;
        $this->idLapangan = $idLapangan;
        $this->tanggalMain = $tanggalMain;
        $this->jamMulai = $jamMulai;
        $this->jamSelesai = $jamSelesai;
        $this->durasi = $durasi;
        $this->hargaPerJam = $hargaPerJam;
        $this->catatan = $catatan;
    }

    public function getIdPelanggan()
    {
        return $this->idPelanggan;
    }

    public function getIdLapangan()
    {
        return $this->idLapangan;
    }

    public function getTanggalMain()
    {
        return $this->tanggalMain;
    }

    public function getJamMulai()
    {
        return $this->jamMulai;
    }

    public function getJamSelesai()
    {
        return $this->jamSelesai;
    }

    public function getDurasi()
    {
        return $this->durasi;
    }

    public function getHargaPerJam()
    {
        return $this->hargaPerJam;
    }

    public function getCatatan()
    {
        return $this->catatan;
    }
}
