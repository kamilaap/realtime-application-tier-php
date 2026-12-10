<?php
class BookingDAO
{
    private $conn;

    public function __construct($db)
    {
        $this->conn = $db;
    }

    // Mengambil seluruh data booking

    public function getAll($limit = 50, $offset = 0)
    {
        $sql = "SELECT
                b.*,
                sb.nama_status
            FROM booking b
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
        $jamSelesai
    ) {
        $sql = "SELECT COUNT(*) AS total
                FROM booking
                WHERE id_lapangan = :id_lapangan
                AND tanggal_main = :tanggal_main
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
            'jam_selesai' => $jamSelesai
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
