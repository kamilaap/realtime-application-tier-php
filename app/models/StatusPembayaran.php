<?php
class StatusPembayaran extends Model {
    public function getIdByNama($nama) {
        return (int) $this->executeQuery(
            "SELECT id FROM status_pembayaran WHERE nama_status = ?", [$nama]
        )->fetchColumn();
    }
}