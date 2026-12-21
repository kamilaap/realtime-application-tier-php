<?php
require_once __DIR__ . '/../config/Constants.php';
require_once __DIR__ . '/../exceptions/AppException.php';

class StatusPembayaran
{
    private int $id;
    private string $namaStatus;

    public function __construct(int $id, string $namaStatus)
    {
        $namaStatus = trim($namaStatus);
        if ($id <= 0 || $namaStatus === '') {
            throw new ValidationException('Data status pembayaran tidak valid');
        }
        $this->id = $id;
        $this->namaStatus = $namaStatus;
    }

    public static function fromArray(array $d): self
    {
        return new self((int) ($d['id'] ?? 0), (string) ($d['nama_status'] ?? ''));
    }

    public function getId(): int            { return $this->id; }
    public function getNamaStatus(): string { return $this->namaStatus; }

    public function isLunas(): bool
    {
        return $this->id === PaymentStatus::LUNAS;
    }

    public function isMenungguVerifikasi(): bool
    {
        return $this->id === PaymentStatus::MENUNGGU_VERIFIKASI;
    }

    /** Hanya pembayaran Menunggu Verifikasi atau Ditolak yang boleh diedit. */
    public function bisaDiedit(): bool
    {
        return in_array($this->id, [PaymentStatus::MENUNGGU_VERIFIKASI, PaymentStatus::DITOLAK], true);
    }

    public function toArray(): array
    {
        return ['id' => $this->id, 'nama_status' => $this->namaStatus];
    }
}