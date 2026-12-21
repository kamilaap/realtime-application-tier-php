<?php

require_once __DIR__ . '/../exceptions/AppException.php';

class Pelanggan
{
    private ?int $id;
    private string $nama = '';
    private string $noHp = '';
    private ?string $email = null;
    private ?string $alamat = null;

    public function __construct(
        string $nama,
        string $noHp,
        ?string $email = null,
        ?string $alamat = null,
        ?int $id = null
    ) {
        $this->id = $id;
        $this->setNama($nama);
        $this->setNoHp($noHp);
        $this->setEmail($email);
        $this->setAlamat($alamat);
    }

    public static function fromArray(array $d): self
    {
        return new self(
            (string) ($d['nama'] ?? ''),
            (string) ($d['no_hp'] ?? ''),
            isset($d['email']) ? (string) $d['email'] : null,
            isset($d['alamat']) ? (string) $d['alamat'] : null,
            isset($d['id']) ? (int) $d['id'] : null
        );
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getNama(): string
    {
        return $this->nama;
    }

    public function getNoHp(): string
    {
        return $this->noHp;
    }

    public function getEmail(): ?string
    {
        return $this->email;
    }

    public function getAlamat(): ?string
    {
        return $this->alamat;
    }

    public function setNama(string $nama): void
    {
        $nama = trim($nama);

        if ($nama === '' || mb_strlen($nama) > 100) {
            throw new ValidationException(
                'Nama wajib diisi (maksimal 100 karakter)'
            );
        }

        $this->nama = $nama;
    }

    public function setNoHp(string $noHp): void
    {
        $hp = preg_replace('/[\s\-]/', '', $noHp);

        if (!preg_match('/^\+?[0-9]{8,15}$/', $hp)) {
            throw new ValidationException(
                'Nomor HP harus 8-15 digit angka'
            );
        }

        $this->noHp = $hp;
    }

    public function setEmail(?string $email): void
    {
        $email = self::nullIfEmpty($email);

        if (
            $email !== null &&
            (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 100)
        ) {
            throw new ValidationException('Format email tidak valid');
        }

        $this->email = $email;
    }

    public function setAlamat(?string $alamat): void
    {
        $this->alamat = self::nullIfEmpty($alamat);
    }

    public function toArray(): array
    {
        return ['id' => $this->id] + $this->toDbArray();
    }

    public function toDbArray(): array
    {
        return [
            'nama' => $this->nama,
            'no_hp' => $this->noHp,
            'email' => $this->email,
            'alamat' => $this->alamat
        ];
    }

    private static function nullIfEmpty($v): ?string
    {
        $v = trim((string) $v);

        return $v === '' ? null : $v;
    }
}
