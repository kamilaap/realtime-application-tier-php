<?php

require_once __DIR__ . '/../config/Config.php';
require_once __DIR__ . '/../config/Database.php';

class DashboardDAO
{
    private PDO $db;

    public function __construct(?PDO $db = null)
    {
        if ($db !== null) {
            $this->db = $db;
        } else {
            $database = new Database();
            $this->db = $database->getConnection();
        }
    }

    public function getRingkasanBooking(string $tanggal): array
    {
        $sql = "SELECT
                    COUNT(b.id) AS total_booking,
                    COALESCE(SUM(CASE WHEN pay.status_bayar = 'Lunas' THEN 1 ELSE 0 END), 0) AS booking_lunas,
                    COALESCE(SUM(CASE WHEN pay.status_bayar IN ('Belum Bayar', 'Menunggu Verifikasi') OR pay.status_bayar IS NULL THEN 1 ELSE 0 END), 0) AS booking_menunggu
                FROM booking b
                JOIN status_booking sb ON b.id_status = sb.id
                LEFT JOIN (
                    SELECT
                        p.id_booking,
                        CASE
                            WHEN MAX(CASE WHEN sp.nama_status = 'Lunas' THEN 1 ELSE 0 END) = 1 THEN 'Lunas'
                            ELSE MAX(COALESCE(sp.nama_status, 'Belum Bayar'))
                        END AS status_bayar
                    FROM pembayaran p
                    LEFT JOIN status_pembayaran sp ON p.id_status_bayar = sp.id
                    GROUP BY p.id_booking
                ) pay ON pay.id_booking = b.id
                WHERE b.tanggal_main = :tanggal
                  AND sb.nama_status <> 'Dibatalkan'";

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['tanggal' => $tanggal]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];

        return [
            'total_booking' => (int) ($row['total_booking'] ?? 0),
            'booking_lunas' => (int) ($row['booking_lunas'] ?? 0),
            'booking_menunggu' => (int) ($row['booking_menunggu'] ?? 0),
        ];
    }

    public function getRingkasanPendapatan(string $tanggal): array
    {
        $sql = "SELECT
                    COALESCE(SUM(p.jumlah_bayar), 0) AS total_pendapatan,
                    COUNT(p.id) AS jumlah_transaksi_lunas
                FROM pembayaran p
                JOIN status_pembayaran sp ON p.id_status_bayar = sp.id
                WHERE sp.nama_status = 'Lunas'
                  AND DATE(p.tanggal_bayar) = :tanggal";

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['tanggal' => $tanggal]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];

        return [
            'total_pendapatan' => (float) ($row['total_pendapatan'] ?? 0.0),
            'jumlah_transaksi_lunas' => (int) ($row['jumlah_transaksi_lunas'] ?? 0),
        ];
    }

    public function getRingkasanLapangan(): array
    {
        $sqlTotal = "SELECT
                        COUNT(*) AS total_lapangan,
                        COALESCE(SUM(CASE WHEN status = 'Tersedia' THEN 1 ELSE 0 END), 0) AS lapangan_aktif
                     FROM lapangan";
        $stmtTotal = $this->db->query($sqlTotal);
        $rowLapangan = $stmtTotal ? ($stmtTotal->fetch(PDO::FETCH_ASSOC) ?: []) : [];

        $sqlMaint = "SELECT COUNT(DISTINCT id_lapangan) AS lapangan_maintenance
                     FROM maintenance
                     WHERE status IN ('Dijadwalkan', 'Proses')";
        $stmtMaint = $this->db->query($sqlMaint);
        $rowMaint = $stmtMaint ? ($stmtMaint->fetch(PDO::FETCH_ASSOC) ?: []) : [];

        $total = (int) ($rowLapangan['total_lapangan'] ?? 0);
        $aktif = (int) ($rowLapangan['lapangan_aktif'] ?? 0);
        $maintenance = (int) ($rowMaint['lapangan_maintenance'] ?? 0);
        $tersedia = max(0, $aktif - $maintenance);

        return [
            'total_lapangan' => $total,
            'lapangan_aktif' => $aktif,
            'lapangan_maintenance' => $maintenance,
            'lapangan_tersedia' => $tersedia,
        ];
    }

    public function getTotalDurasiTerpakai(string $tanggal): int
    {
        $sql = "SELECT COALESCE(SUM(b.durasi), 0) AS total_jam
                FROM booking b
                JOIN status_booking sb ON b.id_status = sb.id
                WHERE b.tanggal_main = :tanggal
                  AND sb.nama_status <> 'Dibatalkan'";

        $stmt = $this->db->prepare($sql);
        $stmt->execute(['tanggal' => $tanggal]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];

        return (int) ($row['total_jam'] ?? 0);
    }

    public function getBookingTerbaru(string $tanggal, int $limit = 5): array
    {
        $sql = "SELECT
                    b.id,
                    b.kode_booking,
                    pl.nama AS nama_pelanggan,
                    l.nama_lapangan,
                    TIME_FORMAT(b.jam_mulai, '%H.%i') AS jam_mulai,
                    TIME_FORMAT(b.jam_selesai, '%H.%i') AS jam_selesai,
                    sb.nama_status AS status_booking,
                    COALESCE(pay.status_bayar, 'Belum Bayar') AS status_pembayaran
                FROM booking b
                JOIN pelanggan pl ON b.id_pelanggan = pl.id
                JOIN lapangan l ON b.id_lapangan = l.id
                JOIN status_booking sb ON b.id_status = sb.id
                LEFT JOIN (
                    SELECT
                        p.id_booking,
                        CASE
                            WHEN MAX(CASE WHEN sp.nama_status = 'Lunas' THEN 1 ELSE 0 END) = 1 THEN 'Lunas'
                            ELSE MAX(COALESCE(sp.nama_status, 'Belum Bayar'))
                        END AS status_bayar
                    FROM pembayaran p
                    LEFT JOIN status_pembayaran sp ON p.id_status_bayar = sp.id
                    GROUP BY p.id_booking
                ) pay ON pay.id_booking = b.id
                WHERE b.tanggal_main = :tanggal
                ORDER BY b.jam_mulai ASC
                LIMIT :limit";

        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':tanggal', $tanggal);
        $stmt->bindValue(':limit', max(1, $limit), PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    public function getInfoPerhatian(): array
    {
        $sql = "SELECT
                    m.id,
                    l.nama_lapangan,
                    m.deskripsi,
                    m.status,
                    pm.nama_prioritas AS prioritas
                FROM maintenance m
                JOIN lapangan l ON m.id_lapangan = l.id
                JOIN prioritas_maintenance pm ON m.id_prioritas = pm.id
                WHERE m.status IN ('Dijadwalkan', 'Proses')
                ORDER BY m.id DESC";

        $stmt = $this->db->query($sql);
        return $stmt ? ($stmt->fetchAll(PDO::FETCH_ASSOC) ?: []) : [];
    }
}