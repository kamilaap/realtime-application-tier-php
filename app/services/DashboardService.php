<?php

require_once __DIR__ . '/../dao/DashboardDAO.php';
require_once __DIR__ . '/../models/DashboardSummary.php';

class DashboardService
{
    private DashboardDAO $dao;
    private const JAM_OPERASIONAL_HARIAN = 14;

    public function __construct(?DashboardDAO $dao = null)
    {
        $this->dao = $dao ?? new DashboardDAO();
    }

    public function getRingkasan(?string $tanggal = null, int $limitBooking = 5): DashboardSummary
    {
        $targetTanggal = ($tanggal !== null && $tanggal !== '') ? $tanggal : date('Y-m-d');

        if (!$this->isValidDate($targetTanggal)) {
            throw new InvalidArgumentException('Format tanggal harus YYYY-MM-DD.');
        }

        $limitAman = max(1, min($limitBooking, 50));

        $booking = $this->dao->getRingkasanBooking($targetTanggal);
        $pendapatan = $this->dao->getRingkasanPendapatan($targetTanggal);
        $lapangan = $this->dao->getRingkasanLapangan();
        $totalJamTerpakai = $this->dao->getTotalDurasiTerpakai($targetTanggal);

        $kapasitasJam = $lapangan['lapangan_tersedia'] * self::JAM_OPERASIONAL_HARIAN;
        $okupansi = $kapasitasJam > 0
            ? round(min(100, ($totalJamTerpakai / $kapasitasJam) * 100), 1)
            : 0.0;

        return new DashboardSummary(
            tanggal: $targetTanggal,
            totalBooking: $booking['total_booking'],
            bookingLunas: $booking['booking_lunas'],
            bookingMenunggu: $booking['booking_menunggu'],
            totalPendapatan: $pendapatan['total_pendapatan'],
            jumlahTransaksiLunas: $pendapatan['jumlah_transaksi_lunas'],
            lapanganTersedia: $lapangan['lapangan_tersedia'],
            totalLapangan: $lapangan['total_lapangan'],
            lapanganMaintenance: $lapangan['lapangan_maintenance'],
            okupansiPersen: $okupansi,
            bookingHariIni: $this->dao->getBookingTerbaru($targetTanggal, $limitAman),
            perluDiperhatikan: $this->dao->getInfoPerhatian()
        );
    }

    private function isValidDate(string $date): bool
    {
        $dt = DateTime::createFromFormat('Y-m-d', $date);
        return $dt !== false && $dt->format('Y-m-d') === $date;
    }
}