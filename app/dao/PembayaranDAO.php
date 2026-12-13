<?php

class PembayaranDAO
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    // Mengambil semua data pembayaran
    public function getAll(): array
    {
        $sql = "SELECT
                    p.*,
                    b.kode_booking,
                    sp.nama_status
                FROM pembayaran p
                LEFT JOIN booking b ON p.id_booking = b.id
                LEFT JOIN status_pembayaran sp ON p.id_status_bayar = sp.id
                ORDER BY p.id DESC";

        return $this->db->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    }

    // Mengambil pembayaran berdasarkan ID
    public function getById(int $id): ?array
    {
        $sql = "SELECT
                    p.*,
                    b.kode_booking,
                    b.total_harga,
                    sp.nama_status
                FROM pembayaran p
                LEFT JOIN booking b ON p.id_booking = b.id
                LEFT JOIN status_pembayaran sp ON p.id_status_bayar = sp.id
                WHERE p.id = :id";

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['id' => $id]);

        $result = $stmt->fetch(PDO::FETCH_ASSOC);

        return $result ?: null;
    }

    // Mengambil data booking
    public function getBooking(int $idBooking): ?array
    {
        $sql = "SELECT
                    id,
                    kode_booking,
                    total_harga,
                    id_status
                FROM booking
                WHERE id = :id";

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['id' => $idBooking]);

        $result = $stmt->fetch(PDO::FETCH_ASSOC);

        return $result ?: null;
    }

    // Mengambil seluruh pembayaran berdasarkan booking
    public function getByBookingId(int $idBooking): array
    {
        $sql = "SELECT *
                FROM pembayaran
                WHERE id_booking = :id_booking
                ORDER BY id ASC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['id_booking' => $idBooking]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Mengambil metode pembayaran
    public function getMetodeById(int $idMetode): ?array
    {
        $sql = "SELECT *
                FROM metode_pembayaran
                WHERE id = :id";

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['id' => $idMetode]);

        $result = $stmt->fetch(PDO::FETCH_ASSOC);

        return $result ?: null;
    }

    // Mengambil ID status pembayaran berdasarkan nama
    public function getStatusId(string $namaStatus): ?int
    {
        $sql = "SELECT id
                FROM status_pembayaran
                WHERE nama_status = :nama_status
                LIMIT 1";

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['nama_status' => $namaStatus]);

        $result = $stmt->fetchColumn();

        return $result !== false ? (int) $result : null;
    }

    // Menambahkan pembayaran
    public function create(array $data): int
    {
        $sql = "INSERT INTO pembayaran (
                    id_booking,
                    jenis_pembayaran,
                    id_metode,
                    id_status_bayar,
                    jumlah_bayar,
                    tanggal_bayar,
                    bukti_pembayaran
                ) VALUES (
                    :id_booking,
                    :jenis_pembayaran,
                    :id_metode,
                    :id_status_bayar,
                    :jumlah_bayar,
                    :tanggal_bayar,
                    :bukti_pembayaran
                )";

        $stmt = $this->db->prepare($sql);

        $stmt->execute([
            'id_booking' => $data['id_booking'],
            'jenis_pembayaran' => $data['jenis_pembayaran'],
            'id_metode' => $data['id_metode'],
            'id_status_bayar' => $data['id_status_bayar'],
            'jumlah_bayar' => $data['jumlah_bayar'],
            'tanggal_bayar' => $data['tanggal_bayar'] ?? date('Y-m-d H:i:s'),
            'bukti_pembayaran' => $data['bukti_pembayaran'] ?? null
        ]);

        return (int) $this->db->lastInsertId();
    }

    // Mengubah status pembayaran
    public function updateStatus(
        int $id,
        int $status,
        ?int $idAdmin = null,
        ?string $catatan = null
    ): bool {
        $sql = "UPDATE pembayaran SET
                    id_status_bayar = :status,
                    diverifikasi_oleh = :id_admin,
                    tanggal_verifikasi = CURRENT_TIMESTAMP,
                    catatan = :catatan
                WHERE id = :id";

        $stmt = $this->db->prepare($sql);

        return $stmt->execute([
            'status' => $status,
            'id_admin' => $idAdmin,
            'catatan' => $catatan,
            'id' => $id
        ]);
    }

    // Mengambil riwayat pembayaran berdasarkan booking
    public function getHistoryByBooking(int $idBooking): array
    {
        $sql = "SELECT
                    p.*,
                    sp.nama_status
                FROM pembayaran p
                LEFT JOIN status_pembayaran sp
                    ON p.id_status_bayar = sp.id
                WHERE p.id_booking = :id_booking
                ORDER BY p.id ASC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['id_booking' => $idBooking]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
