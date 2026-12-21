<?php
require_once __DIR__ . '/../config/Constants.php';
require_once __DIR__ . '/../exceptions/AppException.php';

class StatusBooking
{
    private int $id;
    private string $namaStatus;

    public function __construct(int $id, string $namaStatus)
    {
        $namaStatus = trim($namaStatus);
        if ($id <= 0 || $namaStatus === '') {
            throw new ValidationException('Data status booking tidak valid');
        }
        $this->id = $id;
        $this->namaStatus = $namaStatus;
    }

    public static function fromArray(array $d): self
    {
        return new self((int) ($d['id'] ?? 0), (string) ($d['nama_status'] ?? ''));
    }

    public function getId(): int           { return $this->id; }
    public function getNamaStatus(): string { return $this->namaStatus; }

    /** Status akhir: tidak bisa berpindah ke status lain (Selesai, Dibatalkan). */
    public function isFinal(): bool
    {
        return (BookingStatus::TRANSISI[$this->id] ?? []) === [];
    }

    public function bisaBerpindahKe(int $idTujuan): bool
    {
        return in_array($idTujuan, BookingStatus::TRANSISI[$this->id] ?? [], true);
    }

    public function toArray(): array
    {
        return ['id' => $this->id, 'nama_status' => $this->namaStatus];
    }
}