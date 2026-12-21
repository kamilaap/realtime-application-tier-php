<?php
require_once __DIR__ . '/../exceptions/AppException.php';

class Pembayaran
{
    private ?int $id = null;
    private int $idBooking;
    private string $jenisPembayaran;
    private int $idMetode;
    private float $jumlahBayar;
    private ?string $buktiPembayaran;
    private ?string $catatan;

    public function __construct(
        int $idBooking,
        string $jenisPembayaran,
        int $idMetode,
        float $jumlahBayar,
        ?string $buktiPembayaran = null,
        ?string $catatan = null
    ) {
        if (!in_array($jenisPembayaran, ['DP', 'Pelunasan'], true)) {
            throw new ValidationException('Jenis pembayaran harus DP atau Pelunasan');
        }
        if ($jumlahBayar <= 0) {
            throw new ValidationException('Jumlah bayar harus lebih dari 0');
        }
        $this->idBooking = $idBooking;
        $this->jenisPembayaran = $jenisPembayaran;
        $this->idMetode = $idMetode;
        $this->jumlahBayar = $jumlahBayar;
        $this->buktiPembayaran = self::nullIfEmpty($buktiPembayaran);
        $this->catatan = self::nullIfEmpty($catatan);
    }

    public function validasiBukti(string $namaMetode): void
    {
        if (strcasecmp($namaMetode, 'Tunai') !== 0 && $this->buktiPembayaran === null) {
            throw new ValidationException('Bukti pembayaran wajib untuk metode ' . $namaMetode);
        }
    }

    public function getId(): ?int
    {
        return $this->id;
    }
    public function getIdBooking(): int
    {
        return $this->idBooking;
    }
    public function getJenisPembayaran(): string
    {
        return $this->jenisPembayaran;
    }
    public function getIdMetode(): int
    {
        return $this->idMetode;
    }
    public function getJumlahBayar(): float
    {
        return $this->jumlahBayar;
    }
    public function getBuktiPembayaran(): ?string
    {
        return $this->buktiPembayaran;
    }
    public function getCatatan(): ?string
    {
        return $this->catatan;
    }

    public function toArray(): array
    {
        return ['id' => $this->id] + $this->toDbArray();
    }

    public function toDbArray(): array
    {
        return [
            'id_booking' => $this->idBooking,
            'jenis_pembayaran' => $this->jenisPembayaran,
            'id_metode' => $this->idMetode,
            'jumlah_bayar' => $this->jumlahBayar,
            'bukti_pembayaran' => $this->buktiPembayaran,
            'catatan' => $this->catatan,
        ];
    }

    private static function nullIfEmpty($v): ?string
    {
        $v = trim((string) $v);
        return $v === '' ? null : $v;
    }
}
