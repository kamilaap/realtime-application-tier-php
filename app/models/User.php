<?php

class User{
    public $id;
    public $idRole;
    public $nama;
    public $email;
    public $noHp;
    public $password;
    public $createdAt;
    public $namaRole;

    public function __construct($data = [])
    {
        $this->id = $data['id'] ?? null;
        $this->idRole = $data['id_role'] ?? null;
        $this->nama = $data['nama'] ?? null;
        $this->email = $data['email'] ?? null;
        $this->noHp = $data['no_hp'] ?? null;
        $this->password = $data['password'] ?? null;
        $this->createdAt = $data['created_at'] ?? null;
        $this->namaRole = $data['nama_role'] ?? null;
    }

    public function toArray()
    {
        return [
            'id' => $this->id,
            'id_role' => $this->idRole,
            'nama' => $this->nama,
            'email' => $this->email,
            'no_hp' => $this->noHp,
            'created_at' => $this->createdAt,
            'nama_role' => $this->namaRole
        ];
    }
}
