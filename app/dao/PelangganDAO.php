<?php
require_once __DIR__ . '/../core/Model.php';

class PelangganDAO extends Model
{
    protected function table(): string
    {
        return 'pelanggan';
    }

    public function search(?string $q, int $limit, int $offset): array
    {
        $p = [];
        $sql = 'SELECT * FROM pelanggan';
        if ($q !== null && $q !== '') {
            $sql .= ' WHERE nama LIKE :q1 OR no_hp LIKE :q2 OR email LIKE :q3';
            $p['q1'] = $p['q2'] = $p['q3'] = '%' . $q . '%';
        }
        return $this->paginate($sql . ' ORDER BY id DESC', $p, $limit, $offset);
    }

    public function findByNoHp(string $noHp, int $excludeId = 0): ?array
    {
        $row = $this->run(
            'SELECT id FROM pelanggan WHERE no_hp = :hp AND id <> :ex LIMIT 1',
            ['hp' => $noHp, 'ex' => $excludeId]
        )->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    public function create(array $d): int
    {
        $this->run('INSERT INTO pelanggan (nama, no_hp, email, alamat) VALUES (:nama, :no_hp, :email, :alamat)', [
            'nama' => $d['nama'],
            'no_hp' => $d['no_hp'],
            'email' => $d['email'],
            'alamat' => $d['alamat'],
        ]);
        return (int) $this->conn->lastInsertId();
    }

    public function update(int $id, array $d): void
    {
        $this->run('UPDATE pelanggan SET nama = :nama, no_hp = :no_hp, email = :email, alamat = :alamat WHERE id = :id', [
            'nama' => $d['nama'],
            'no_hp' => $d['no_hp'],
            'email' => $d['email'],
            'alamat' => $d['alamat'],
            'id' => $id,
        ]);
    }

    public function countBooking(int $id): int
    {
        return (int) $this->run('SELECT COUNT(*) FROM booking WHERE id_pelanggan = :id', ['id' => $id])->fetchColumn();
    }
}
