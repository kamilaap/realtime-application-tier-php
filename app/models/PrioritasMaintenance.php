<?php

class PrioritasMaintenance
{
    private $id;
    private $namaPrioritas;

    public function __construct($data = [])
    {
        $this->id = $data['id'] ?? null;
        $this->namaPrioritas = $data['nama_prioritas'] ?? null;
    }

    public function getId() { return $this->id; }
    public function getNamaPrioritas() { return $this->namaPrioritas; }
}
