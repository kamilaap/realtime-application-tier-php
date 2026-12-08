<?php

class DashboardSummary
{
    public function __construct(
        public string $tanggal = '',
        public int $totalBooking = 0,
        public int $bookingLunas = 0,
        public int $bookingMenunggu = 0,
        public float $totalPendapatan = 0.0,
        public int $jumlahTransaksiLunas = 0,
        public int $lapanganTersedia = 0,
        public int $totalLapangan = 0,
        public int $lapanganMaintenance = 0,
        public float $okupansiPersen = 0.0,
        public array $bookingHariIni = [],
        public array $perluDiperhatikan = []
    ) {}

    public function toArray(): array
    {
        return [
            'tanggal' => $this->tanggal,
            'ringkasan_booking' => [
                'total' => $this->totalBooking,
                'lunas' => $this->bookingLunas,
                'menunggu' => $this->bookingMenunggu,
            ],
            'ringkasan_pendapatan' => [
                'total' => $this->totalPendapatan,
                'dari_booking_lunas' => $this->jumlahTransaksiLunas,
            ],
            'ringkasan_lapangan' => [
                'tersedia' => $this->lapanganTersedia,
                'total' => $this->totalLapangan,
                'maintenance' => $this->lapanganMaintenance,
            ],
            'okupansi_persen' => $this->okupansiPersen,
            'booking_hari_ini' => $this->bookingHariIni,
            'perlu_diperhatikan' => $this->perluDiperhatikan,
        ];
    }
}