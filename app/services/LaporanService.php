<?php

require_once __DIR__ . '/../dao/LaporanDAO.php';

class LaporanService
{
    private LaporanDAO $dao;

    public function __construct(?LaporanDAO $dao = null)
    {
        $this->dao = $dao ?? new LaporanDAO();
    }

    public function getLaporan(?string $startDate = null, ?string $endDate = null): array
    {
        $awal = ($startDate !== null && $startDate !== '') ? $startDate : date('Y-m-01');
        $akhir = ($endDate !== null && $endDate !== '') ? $endDate : date('Y-m-d');

        if (!$this->isValidDate($awal) || !$this->isValidDate($akhir)) {
            throw new InvalidArgumentException('Format start_date dan end_date harus YYYY-MM-DD.');
        }

        if ($awal > $akhir) {
            throw new InvalidArgumentException('start_date tidak boleh lebih besar dari end_date.');
        }

        return [
            'periode' => [
                'start_date' => $awal,
                'end_date' => $akhir,
            ],
            'ringkasan' => $this->dao->getRingkasanLaporan($awal, $akhir),
            'pendapatan_harian' => $this->dao->getPendapatanHarian($awal, $akhir),
            'rekap_per_lapangan' => $this->dao->getRekapPerLapangan($awal, $akhir),
            'detail_transaksi' => $this->dao->getDetailTransaksiLaporan($awal, $akhir),
        ];
    }

    private function isValidDate(string $date): bool
    {
        $dt = DateTime::createFromFormat('Y-m-d', $date);
        return $dt !== false && $dt->format('Y-m-d') === $date;
    }
}