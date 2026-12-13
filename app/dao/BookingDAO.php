<?php

class BookingDAO
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    // Mengambil semua data booking
    public function getAll(): array
    {
        $sql = "SELECT 
                    b.*,
                    sb.nama_status
                FROM booking b
                LEFT JOIN status_booking sb 
                    ON b.id_status = sb.id
                ORDER BY b.id DESC";

        return $this->db->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    }

    // Mengambil booking berdasarkan ID
    public function getById(int $id): ?array
    {
        $sql = "SELECT 
                    b.*,
                    sb.nama_status
                FROM booking b
                LEFT JOIN status_booking sb 
                    ON b.id_status = sb.id
                WHERE b.id = :id";

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['id' => $id]);

        $result = $stmt->fetch(PDO::FETCH_ASSOC);

        return $result ?: null;
    }

    // Mengecek ketersediaan lapangan
   
public function checkAvailability(
    int $idLapangan,
    string $tanggal,
    string $jamMulai,
    string $jamSelesai,
    ?int $excludeId = null
): bool {
    $sql = "SELECT COUNT(*)
            FROM booking b
            INNER JOIN status_booking sb
                ON b.id_status = sb.id
            WHERE b.id_lapangan = :id_lapangan
            AND b.tanggal_main = :tanggal
            AND sb.nama_status != 'Dibatalkan'
            AND b.jam_mulai < :jam_selesai
            AND b.jam_selesai > :jam_mulai";

    $params = [
        'id_lapangan' => $idLapangan,
        'tanggal' => $tanggal,
        'jam_selesai' => $jamSelesai,
        'jam_mulai' => $jamMulai
    ];

    if ($excludeId !== null) {
        $sql .= " AND b.id != :exclude_id";
        $params['exclude_id'] = $excludeId;
    }

    $stmt = $this->db->prepare($sql);
    $stmt->execute($params);

    return (int) $stmt->fetchColumn() === 0;
}


    // Menambahkan booking
    public function create(array $data): int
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

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            'kode_booking' => $data['kode_booking'],
            'id_pelanggan' => $data['id_pelanggan'],
            'id_lapangan' => $data['id_lapangan'],
            'id_admin' => $data['id_admin'] ?? null,
            'id_status' => $data['id_status'] ?? 1,
            'tanggal_main' => $data['tanggal_main'],
            'jam_mulai' => $data['jam_mulai'],
            'jam_selesai' => $data['jam_selesai'],
            'durasi' => $data['durasi'],
            'harga_per_jam' => $data['harga_per_jam'],
            'total_harga' => $data['total_harga'],
            'catatan' => $data['catatan'] ?? null
        ]);

        return (int) $this->db->lastInsertId();
    }

    // Memperbarui data booking
    public function update(int $id, array $data): bool
    {
        $sql = "UPDATE booking SET
                    id_lapangan = :id_lapangan,
                    tanggal_main = :tanggal_main,
                    jam_mulai = :jam_mulai,
                    jam_selesai = :jam_selesai,
                    durasi = :durasi,
                    harga_per_jam = :harga_per_jam,
                    total_harga = :total_harga,
                    catatan = :catatan
                WHERE id = :id";

        $stmt = $this->db->prepare($sql);

        return $stmt->execute([
            'id_lapangan' => $data['id_lapangan'],
            'tanggal_main' => $data['tanggal_main'],
            'jam_mulai' => $data['jam_mulai'],
            'jam_selesai' => $data['jam_selesai'],
            'durasi' => $data['durasi'],
            'harga_per_jam' => $data['harga_per_jam'],
            'total_harga' => $data['total_harga'],
            'catatan' => $data['catatan'] ?? null,
            'id' => $id
        ]);
    }

    // Mengubah status booking
    public function updateStatus(int $id, int $status): bool
    {
        $sql = "UPDATE booking
                SET id_status = :status
                WHERE id = :id";

        $stmt = $this->db->prepare($sql);

        return $stmt->execute([
            'status' => $status,
            'id' => $id
        ]);
    }

    // Mengecek apakah booking sudah memiliki pembayaran
    public function hasPayment(int $idBooking): bool
    {
        $sql = "SELECT COUNT(*)
                FROM pembayaran
                WHERE id_booking = :id_booking";

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['id_booking' => $idBooking]);

        return (int) $stmt->fetchColumn() > 0;
    }
}
