<?php

class JenisOlahraga
{
    private $id;
    private $namaOlahraga;
    private $deskripsi;

    public function __construct($data = [])
    {
        $this->id = $data['id'] ?? null;
        $this->namaOlahraga = $data['nama_olahraga'] ?? null;
        $this->deskripsi = $data['deskripsi'] ?? null;
    }

    public function getId() { return $this->id; }
    public function getNamaOlahraga() { return $this->namaOlahraga; }
    public function getDeskripsi() { return $this->deskripsi; }
}
