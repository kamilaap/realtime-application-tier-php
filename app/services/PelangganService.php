<?php
require_once __DIR__ . '/../dao/PelangganDAO.php';
require_once __DIR__ . '/../exceptions/AppException.php';
require_once __DIR__ . '/WebSocketService.php';

class PelangganService
{
    private PelangganDAO $dao;
    private WebSocketService $ws;

    public function __construct(PDO $db)
    {
        $this->dao = new PelangganDAO($db);
        $this->ws = new WebSocketService();
    }

    public function list(?string $q, int $limit, int $offset): array
    {
        return $this->dao->search($q, $limit, $offset);
    }

    public function get(int $id): array
    {
        $p = $id > 0 ? $this->dao->findById($id) : null;
        if (!$p) {
            throw new NotFoundException('Data pelanggan tidak ditemukan');
        }
        return $p;
    }

    public function create(array $in): array
    {
        $d = $this->clean($in);
        if ($this->dao->findByNoHp($d['no_hp'])) {
            throw new ConflictException('Nomor HP sudah terdaftar');
        }
        $id = $this->dao->create($d);
        $row = $this->dao->findById($id);
        $this->ws->emit('pelanggan.created', $row);
        return $row;
    }

    public function update(int $id, array $in): array
    {
        $cur = $this->get($id);
        $d = $this->clean($in + $cur);
        if ($this->dao->findByNoHp($d['no_hp'], $id)) {
            throw new ConflictException('Nomor HP sudah dipakai pelanggan lain');
        }
        $this->dao->update($id, $d);
        $row = $this->dao->findById($id);
        $this->ws->emit('pelanggan.updated', $row);
        return $row;
    }

    public function delete(int $id): void
    {
        $cur = $this->get($id);
        if ($this->dao->countBooking($id) > 0) {
            throw new ConflictException('Pelanggan masih memiliki data booking, tidak dapat dihapus');
        }
        $this->dao->deleteById($id);
        $this->ws->emit('pelanggan.deleted', ['id' => $id, 'nama' => $cur['nama']]);
    }

    private function clean(array $in): array
    {
        $nama = trim((string) ($in['nama'] ?? ''));
        $hp = preg_replace('/[\s\-]/', '', (string) ($in['no_hp'] ?? ''));
        $email = trim((string) ($in['email'] ?? ''));
        $alamat = trim((string) ($in['alamat'] ?? ''));

        if ($nama === '' || mb_strlen($nama) > 100) {
            throw new ValidationException('Nama wajib diisi (maksimal 100 karakter)');
        }
        if (!preg_match('/^\+?[0-9]{8,15}$/', $hp)) {
            throw new ValidationException('Nomor HP harus 8-15 digit angka');
        }
        if ($email !== '' && (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 100)) {
            throw new ValidationException('Format email tidak valid');
        }
        return ['nama' => $nama, 'no_hp' => $hp, 'email' => $email !== '' ? $email : null, 'alamat' => $alamat !== '' ? $alamat : null];
    }
}
