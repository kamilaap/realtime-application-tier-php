<?php

class Role
{
    public $id;
    public $namaRole;

    public function __construct($data = [])
    {
        $this->id = $data['id'] ?? null;
        $this->namaRole = $data['nama_role'] ?? null;
    }

    public function toArray()
    {
        return [
            'id' => $this->id,
            'nama_role' => $this->namaRole
        ];
    }
}
