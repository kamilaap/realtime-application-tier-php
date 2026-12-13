<?php
class MetodePembayaran extends Model {
    public function getAll() {
        return $this->executeQuery("SELECT * FROM metode_pembayaran ORDER BY id")->fetchAll();
    }

    public function getById($id) {
        return $this->executeQuery("SELECT * FROM metode_pembayaran WHERE id = ?", [$id])->fetch();
    }

    public function namaDipakai($nama, $kecualiId = 0) {
        return $this->executeQuery("SELECT COUNT(*) FROM metode_pembayaran
            WHERE nama_metode = ? AND id <> ?", [$nama, $kecualiId])->fetchColumn() > 0;
    }

    public function sudahDipakai($id) {
        return $this->executeQuery("SELECT COUNT(*) FROM pembayaran
            WHERE id_metode = ?", [$id])->fetchColumn() > 0;
    }

    public function create($nama) {
        $this->executeQuery("INSERT INTO metode_pembayaran (nama_metode) VALUES (?)", [$nama]);
        return (int) $this->conn->lastInsertId();
    }

    public function update($id, $nama) {
        $this->executeQuery("UPDATE metode_pembayaran SET nama_metode = ? WHERE id = ?", [$nama, $id]);
    }

    public function delete($id) {
        $this->executeQuery("DELETE FROM metode_pembayaran WHERE id = ?", [$id]);
    }
}