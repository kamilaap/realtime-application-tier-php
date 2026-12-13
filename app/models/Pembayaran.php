<?php

class Pembayaran extends Model
{
    // Mengambil seluruh data pembayaran
    public function getAll($limit = 50, $offset = 0)
    {
        $sql = "SELECT
                    p.*,
                    mp.nama_metode,
                    sp.nama_status,
                    b.kode_booking
                FROM pembayaran p
                LEFT JOIN metode_pembayaran mp
                    ON p.id_metode = mp.id
                LEFT JOIN status_pembayaran sp
                    ON p.id_status_bayar = sp.id
                LEFT JOIN booking b
                    ON p.id_booking = b.id
                ORDER BY p.id DESC
                LIMIT :limit OFFSET :offset";

        $stmt = $this->conn->prepare($sql);
        $stmt->bindValue(':limit', (int) $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', (int) $offset, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Mengambil pembayaran berdasarkan ID
    public function getById($id)
    {
        $sql = "SELECT
                    p.*,
                    mp.nama_metode,
                    sp.nama_status,
                    b.kode_booking
                FROM pembayaran p
                LEFT JOIN metode_pembayaran mp
                    ON p.id_metode = mp.id
                LEFT JOIN status_pembayaran sp
                    ON p.id_status_bayar = sp.id
                LEFT JOIN booking b
                    ON p.id_booking = b.id
                WHERE p.id = :id";

        $stmt = $this->conn->prepare($sql);
        $stmt->execute(['id' => $id]);

        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    // Mengambil data booking untuk pembayaran
    public function getBooking($idBooking)
    {
        $sql = "SELECT id, kode_booking, total_harga, id_status
                FROM booking
                WHERE id = :id";

        $stmt = $this->conn->prepare($sql);
        $stmt->execute(['id' => $idBooking]);

        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    // Memeriksa apakah booking sudah memiliki pembayaran
    public function getByBookingId($idBooking)
    {
        $sql = "SELECT *
                FROM pembayaran
                WHERE id_booking = :id_booking";

        $stmt = $this->conn->prepare($sql);
        $stmt->execute(['id_booking' => $idBooking]);

        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    // Mengambil metode pembayaran
    public function getMetodeById($idMetode)
    {
        $sql = "SELECT *
                FROM metode_pembayaran
                WHERE id = :id";

        $stmt = $this->conn->prepare($sql);
        $stmt->execute(['id' => $idMetode]);

        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    // Membuat pembayaran
    public function create($data)
    {
        $sql = "INSERT INTO pembayaran (
                    id_booking,
                    id_metode,
                    id_status_bayar,
                    jumlah_bayar,
                    tanggal_bayar,
                    bukti_pembayaran,
                    diverifikasi_oleh,
                    tanggal_verifikasi,
                    catatan
                ) VALUES (
                    :id_booking,
                    :id_metode,
                    :id_status_bayar,
                    :jumlah_bayar,
                    :tanggal_bayar,
                    :bukti_pembayaran,
                    :diverifikasi_oleh,
                    :tanggal_verifikasi,
                    :catatan
                )";

        $stmt = $this->conn->prepare($sql);
        $stmt->execute($data);

        return $this->conn->lastInsertId();
    }

    // Mengubah status pembayaran
    public function updateStatus($id, $idStatus, $idAdmin, $catatan = null)
    {
        $sql = "UPDATE pembayaran
                SET id_status_bayar = :id_status_bayar,
                    diverifikasi_oleh = :diverifikasi_oleh,
                    tanggal_verifikasi = NOW(),
                    catatan = :catatan
                WHERE id = :id";

        $stmt = $this->conn->prepare($sql);

        return $stmt->execute([
            'id_status_bayar' => $idStatus,
            'diverifikasi_oleh' => $idAdmin,
            'catatan' => $catatan,
            'id' => $id
        ]);
    }

    public function update($id, $idMetode, $bukti, $catatan)
    {
        $this->conn->prepare("UPDATE pembayaran SET id_metode = ?,
            bukti_pembayaran = ?, catatan = ? WHERE id = ?")
            ->execute([$idMetode, $bukti, $catatan, $id]);
    }

    public function konfirmasiBooking($idBooking)
    {
        $this->conn->prepare("UPDATE booking SET id_status = 2
            WHERE id = ? AND id_status = 1")->execute([$idBooking]);
    }

    // Mengambil riwayat pembayaran berdasarkan booking
    public function getHistoryByBooking($idBooking)
    {
        $sql = "SELECT
                    p.*,
                    mp.nama_metode,
                    sp.nama_status
                FROM pembayaran p
                LEFT JOIN metode_pembayaran mp
                    ON p.id_metode = mp.id
                LEFT JOIN status_pembayaran sp
                    ON p.id_status_bayar = sp.id
                WHERE p.id_booking = :id_booking
                ORDER BY p.id DESC";

        $stmt = $this->conn->prepare($sql);
        $stmt->execute(['id_booking' => $idBooking]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}