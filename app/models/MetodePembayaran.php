<?php
require_once __DIR__ . '/../exceptions/AppException.php';

class MetodePembayaran
{
    private int $id;
    private string $namaMetode;

    public function __construct(int $id, string $namaMetode)
    {
        $namaMetode = trim($namaMetode);
        if ($id <= 0 || $namaMetode === '') {
            throw new ValidationException('Data metode pembayaran tidak valid');
        }
        $this->id = $id;
        $this->namaMetode = $namaMetode;
    }

    public static function fromArray(array $d): self
    {
        return new self((int) ($d['id'] ?? 0), (string) ($d['nama_metode'] ?? ''));
    }

    public function getId(): int            { return $this->id; }
    public function getNamaMetode(): string { return $this->namaMetode; }

    public function isTunai(): bool
    {
        return strcasecmp($this->namaMetode, 'Tunai') === 0;
    }

    /** Transfer dan QRIS wajib bukti, Tunai tidak. */
    public function wajibBukti(): bool
    {
        return !$this->isTunai();
    }

    public function toArray(): array
    {
        return ['id' => $this->id, 'nama_metode' => $this->namaMetode];
    }
}