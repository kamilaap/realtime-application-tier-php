<?php

class Pelanggan
{
    public $id;
    public $nama;
    public $noHp;
    public $email;
    public $alamat;
    public $createdAt;

    public function __construct($data = [])
    {
        $this->id = $data['id'] ?? null;
        $this->nama = $data['nama'] ?? null;
        $this->noHp = $data['no_hp'] ?? null;
        $this->email = $data['email'] ?? null;
        $this->alamat = $data['alamat'] ?? null;
        $this->createdAt = $data['created_at'] ?? null;
    }

    public function toArray()
    {
        return [
            'id' => $this->id,
            'nama' => $this->nama,
            'no_hp' => $this->noHp,
            'email' => $this->email,
            'alamat' => $this->alamat,
            'created_at' => $this->createdAt
        ];
    }
}
