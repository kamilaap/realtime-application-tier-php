<?php
class Booking extends Model
{
    // Mengambil seluruh data booking

    public function getAll($limit = 50, $offset = 0)
    {
        $sql = "SELECT
                b.*,
                sb.nama_status,
                pl.nama AS nama_pelanggan,
                l.nama_lapangan,
                (SELECT COALESCE(SUM(p.jumlah_bayar), 0) FROM pembayaran p
                  WHERE p.id_booking = b.id AND p.id_status_bayar = 3) AS total_dibayar
            FROM booking b
            LEFT JOIN pelanggan pl ON b.id_pelanggan = pl.id
            LEFT JOIN lapangan l ON b.id_lapangan = l.id
            LEFT JOIN status_booking sb
                ON b.id_status = sb.id
            ORDER BY b.id DESC
            LIMIT :limit OFFSET :offset";

        $stmt = $this->conn->prepare($sql);

        $stmt->bindValue(':limit', (int) $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', (int) $offset, PDO::PARAM_INT);

        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }


    // Mengambil booking berdasarkan ID
    public function getById($id)
    {
        $sql = "SELECT *
                FROM booking
                WHERE id = :id";

        $stmt = $this->conn->prepare($sql);
        $stmt->execute(['id' => $id]);

        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    // Memeriksa bentrok jadwal lapangan
    public function checkAvailability(
        $idLapangan,
        $tanggalMain,
        $jamMulai,
        $jamSelesai,
        $kecualiId = 0
    ) {
        $sql = "SELECT COUNT(*) AS total
                FROM booking
                WHERE id_lapangan = :id_lapangan
                AND tanggal_main = :tanggal_main
                AND id <> :kecuali
                AND jam_mulai < :jam_selesai
                AND jam_selesai > :jam_mulai
                AND id_status NOT IN (
                    SELECT id FROM status_booking
                    WHERE nama_status = 'Dibatalkan'
                )";

        $stmt = $this->conn->prepare($sql);

        $stmt->execute([
            'id_lapangan' => $idLapangan,
            'tanggal_main' => $tanggalMain,
            'jam_mulai' => $jamMulai,
            'jam_selesai' => $jamSelesai,
            'kecuali' => $kecualiId
        ]);

        return $stmt->fetch(PDO::FETCH_ASSOC)['total'] == 0;
    }

    // Menambahkan booking
    public function create($data)
    {
        $sql = "INSERT INTO booking (
                    kode_booking,
                    id_pelanggan,
                    id_lapangan,
                    id_admin,
                    id_status,
                    tanggal_main,
                    jam_mulai,
                    jam_selesai,
                    durasi,
                    harga_per_jam,
                    total_harga,
                    catatan
                ) VALUES (
                    :kode_booking,
                    :id_pelanggan,
                    :id_lapangan,
                    :id_admin,
                    :id_status,
                    :tanggal_main,
                    :jam_mulai,
                    :jam_selesai,
                    :durasi,
                    :harga_per_jam,
                    :total_harga,
                    :catatan
                )";

        $stmt = $this->conn->prepare($sql);
        $stmt->execute($data);

        return $this->conn->lastInsertId();
    }

    // Mengubah status booking
    public function updateStatus($id, $idStatus)
    {
        $sql = "UPDATE booking
                SET id_status = :id_status
                WHERE id = :id";

        $stmt = $this->conn->prepare($sql);

        return $stmt->execute([
            'id_status' => $idStatus,
            'id' => $id
        ]);
    }
    public function update($id, $data)
    {
        $set = implode(', ', array_map(fn($k) => "$k = :$k", array_keys($data)));
        $this->conn->prepare("UPDATE booking SET $set WHERE id = :id")
            ->execute($data + ['id' => $id]);
    }

    public function cancel($id, $alasan)
    {
        $this->conn->prepare("UPDATE booking SET id_status = 4,
            waktu_pembatalan = NOW(), alasan_pembatalan = :alasan WHERE id = :id")
            ->execute(['alasan' => $alasan, 'id' => $id]);
    }

    public function adaPembayaran($id)
    {
        $stmt = $this->conn->prepare("SELECT COUNT(*) FROM pembayaran
            WHERE id_booking = ? AND id_status_bayar <> 4");
        $stmt->execute([$id]);
        return $stmt->fetchColumn() > 0;
    }

    public function totalDibayar($id)
    {
        $stmt = $this->conn->prepare("SELECT COALESCE(SUM(jumlah_bayar), 0)
            FROM pembayaran WHERE id_booking = ? AND id_status_bayar = 3");
        $stmt->execute([$id]);
        return (float) $stmt->fetchColumn();
    }

    public function getLapanganById($id)
    {
        $query = "SELECT id, nama_lapangan, harga_per_jam
              FROM lapangan
              WHERE id = :id";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $id);
        $stmt->execute();

        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
}