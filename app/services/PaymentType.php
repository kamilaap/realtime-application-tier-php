<?php
require_once __DIR__ . '/../config/Constants.php';
require_once __DIR__ . '/../exceptions/AppException.php';

abstract class PaymentType
{
    abstract public function jenis(): string;

    /** Memvalidasi aturan jenis pembayaran dan mengembalikan jumlah final yang harus dicatat. */
    abstract public function validate(array $ringkasan, ?float $jumlah): float;

    public static function create(string $jenis): PaymentType
    {
        switch (strtolower(trim($jenis))) {
            case 'dp':        return new DpPayment();
            case 'pelunasan': return new PelunasanPayment();
            default: throw new ValidationException('Jenis pembayaran harus DP atau Pelunasan');
        }
    }

    public static function minDp(float $total): float
    {
        return ceil($total * PaymentRule::DP_MIN_PERCENT / 100);
    }

    protected static function rp(float $n): string
    {
        return 'Rp' . number_format($n, 0, ',', '.');
    }
}

class DpPayment extends PaymentType
{
    public function jenis(): string { return 'DP'; }

    public function validate(array $r, ?float $jumlah): float
    {
        $total = (float) $r['total_harga'];
        if ((float) $r['terverifikasi'] > 0) {
            throw new ConflictException('DP hanya untuk booking yang belum memiliki pembayaran terverifikasi');
        }
        if ($jumlah === null) {
            throw new ValidationException('jumlah_bayar wajib diisi untuk DP');
        }
        $min = self::minDp($total);
        if ($jumlah + 0.009 < $min) {
            throw new ValidationException('DP minimal ' . self::rp($min) . ' (' . PaymentRule::DP_MIN_PERCENT . '% dari total)');
        }
        if ($jumlah + 0.009 >= $total) {
            throw new ValidationException('Jumlah DP harus kurang dari total tagihan, gunakan jenis Pelunasan');
        }
        return $jumlah;
    }
}

class PelunasanPayment extends PaymentType
{
    public function jenis(): string { return 'Pelunasan'; }

    public function validate(array $r, ?float $jumlah): float
    {
        $sisa = (float) $r['total_harga'] - (float) $r['terverifikasi'];
        if ($sisa <= 0.009) {
            throw new ConflictException('Booking sudah lunas');
        }
        if ($jumlah === null) {
            return $sisa;
        }
        if (abs($jumlah - $sisa) > 0.009) {
            throw new ValidationException('Pelunasan harus sebesar sisa tagihan ' . self::rp($sisa));
        }
        return $sisa;
    }
}