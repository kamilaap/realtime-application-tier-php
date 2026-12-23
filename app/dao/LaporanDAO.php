
<?php

require_once __DIR__ . '/../config/Config.php';
require_once __DIR__ . '/../config/Database.php';

class LaporanDAO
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

    /**
     * Subquery untuk mengambil ringkasan pembayaran setiap booking.
     */
    private function paymentSummarySubquery(): string
    {
        return "(
            SELECT
                p.id_booking,
                COALESCE(
                    SUM(
                        CASE
                            WHEN sp.nama_status = 'Lunas'
                            THEN p.jumlah_bayar
                            ELSE 0
                        END
                    ),
                    0
                ) AS total_bayar_lunas,
                CASE
                    WHEN MAX(
                        CASE
                            WHEN sp.nama_status = 'Lunas' THEN 1
                            ELSE 0
                        END
                    ) = 1
                    THEN 'Lunas'
                    ELSE COALESCE(
                        MAX(sp.nama_status),
                        'Belum Bayar'
                    )
                END AS status_bayar
            FROM pembayaran p
            LEFT JOIN status_pembayaran sp
                ON p.id_status_bayar = sp.id
            GROUP BY p.id_booking
        )";
    }

    /**
     * Mengambil ringkasan laporan.
     */
    public function getRingkasanLaporan(
        string $startDate,
        string $endDate
    ): array {
        $paySub = $this->paymentSummarySubquery();

        $sql = "SELECT
                    COUNT(b.id) AS total_booking,

                    COALESCE(
                        SUM(
                            CASE
                                WHEN pay.status_bayar = 'Lunas'
                                THEN 1
                                ELSE 0
                            END
                        ),
                        0
                    ) AS booking_lunas,

                    COALESCE(
                        SUM(
                            CASE
                                WHEN pay.status_bayar = 'Lunas'
                                THEN COALESCE(
                                    NULLIF(pay.total_bayar_lunas, 0),
                                    b.total_harga
                                )
                                ELSE 0
                            END
                        ),
                        0
                    ) AS pendapatan_diterima,

                    COALESCE(
                        SUM(
                            CASE
                                WHEN pay.status_bayar <> 'Lunas'
                                     OR pay.status_bayar IS NULL
                                THEN 1
                                ELSE 0
                            END
                        ),
                        0
                    ) AS booking_belum_dibayar,

                    COALESCE(
                        SUM(
                            CASE
                                WHEN pay.status_bayar <> 'Lunas'
                                     OR pay.status_bayar IS NULL
                                THEN b.total_harga
                                ELSE 0
                            END
                        ),
                        0
                    ) AS total_tagihan_belum_dibayar

                FROM booking b
                JOIN status_booking sb
                    ON b.id_status = sb.id
                LEFT JOIN {$paySub} pay
                    ON pay.id_booking = b.id

                WHERE b.tanggal_main BETWEEN :start_date AND :end_date
                  AND sb.nama_status <> 'Dibatalkan'";

        $stmt = $this->db->prepare($sql);

        $stmt->execute([
            'start_date' => $startDate,
            'end_date' => $endDate,
        ]);

        $row = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];

        return [
            'total_booking' => (int) ($row['total_booking'] ?? 0),
            'booking_lunas' => (int) ($row['booking_lunas'] ?? 0),
            'pendapatan_diterima' => (float) ($row['pendapatan_diterima'] ?? 0),
            'booking_belum_dibayar' => (int) ($row['booking_belum_dibayar'] ?? 0),
            'total_tagihan_belum_dibayar' => (float) ($row['total_tagihan_belum_dibayar'] ?? 0),
        ];
    }

    /**
     * Mengambil pendapatan harian.
     */
    public function getPendapatanHarian(
        string $startDate,
        string $endDate
    ): array {
        $paySub = $this->paymentSummarySubquery();

        $sql = "SELECT
                    b.tanggal_main AS tanggal,

                    COALESCE(
                        SUM(
                            CASE
                                WHEN pay.status_bayar = 'Lunas'
                                THEN COALESCE(
                                    NULLIF(pay.total_bayar_lunas, 0),
                                    b.total_harga
                                )
                                ELSE 0
                            END
                        ),
                        0
                    ) AS pendapatan,

                    COUNT(b.id) AS total_booking

                FROM booking b
                JOIN status_booking sb
                    ON b.id_status = sb.id
                LEFT JOIN {$paySub} pay
                    ON pay.id_booking = b.id

                WHERE b.tanggal_main BETWEEN :start_date AND :end_date
                  AND sb.nama_status <> 'Dibatalkan'

                GROUP BY b.tanggal_main
                ORDER BY b.tanggal_main ASC";

        $stmt = $this->db->prepare($sql);

        $stmt->execute([
            'start_date' => $startDate,
            'end_date' => $endDate,
        ]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    /**
     * Mengambil rekap booking berdasarkan lapangan.
     */
    public function getRekapPerLapangan(
        string $startDate,
        string $endDate
    ): array {
        $paySub = $this->paymentSummarySubquery();

        $sql = "SELECT
                    l.id AS id_lapangan,
                    l.nama_lapangan,

                    COUNT(b.id) AS jumlah_booking,

                    COALESCE(
                        SUM(
                            CASE
                                WHEN pay.status_bayar = 'Lunas'
                                THEN 1
                                ELSE 0
                            END
                        ),
                        0
                    ) AS jumlah_lunas,

                    COALESCE(
                        SUM(
                            CASE
                                WHEN pay.status_bayar = 'Lunas'
                                THEN COALESCE(
                                    NULLIF(pay.total_bayar_lunas, 0),
                                    b.total_harga
                                )
                                ELSE 0
                            END
                        ),
                        0
                    ) AS pendapatan

                FROM lapangan l

                LEFT JOIN booking b
                    ON b.id_lapangan = l.id
                    AND b.tanggal_main BETWEEN :start_date AND :end_date

                LEFT JOIN status_booking sb
                    ON b.id_status = sb.id

                LEFT JOIN {$paySub} pay
                    ON pay.id_booking = b.id

                WHERE b.id IS NULL
                   OR sb.nama_status <> 'Dibatalkan'

                GROUP BY l.id, l.nama_lapangan
                ORDER BY l.id ASC";

        $stmt = $this->db->prepare($sql);

        $stmt->execute([
            'start_date' => $startDate,
            'end_date' => $endDate,
        ]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    /**
     * Mengambil detail transaksi laporan.
     */
    public function getDetailTransaksiLaporan(
        string $startDate,
        string $endDate
    ): array {
        $paySub = $this->paymentSummarySubquery();

        $sql = "SELECT
                    b.id,
                    b.kode_booking,
                    b.tanggal_main,

                    TIME_FORMAT(
                        b.jam_mulai,
                        '%H.%i'
                    ) AS jam_mulai,

                    TIME_FORMAT(
                        b.jam_selesai,
                        '%H.%i'
                    ) AS jam_selesai,

                    b.durasi,
                    b.total_harga,

                    pl.nama AS nama_pelanggan,
                    l.nama_lapangan,

                    sb.nama_status AS status_booking,

                    COALESCE(
                        pay.status_bayar,
                        'Belum Bayar'
                    ) AS status_pembayaran,

                    COALESCE(
                        pay.total_bayar_lunas,
                        0
                    ) AS jumlah_bayar

                FROM booking b

                JOIN pelanggan pl
                    ON b.id_pelanggan = pl.id

                JOIN lapangan l
                    ON b.id_lapangan = l.id

                JOIN status_booking sb
                    ON b.id_status = sb.id

                LEFT JOIN {$paySub} pay
                    ON pay.id_booking = b.id

                WHERE b.tanggal_main BETWEEN :start_date AND :end_date
                  AND sb.nama_status <> 'Dibatalkan'

                ORDER BY b.tanggal_main ASC, b.jam_mulai ASC";

        $stmt = $this->db->prepare($sql);

        $stmt->execute([
            'start_date' => $startDate,
            'end_date' => $endDate,
        ]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }
}