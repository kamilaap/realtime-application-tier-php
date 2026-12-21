<?php
require_once __DIR__ . '/../core/Model.php';
require_once __DIR__ . '/../config/Constants.php';
require_once __DIR__ . '/../exceptions/AppException.php';

class BookingDAO extends Model
{
    private const DETAIL = "SELECT b.*, p.nama AS nama_pelanggan, l.nama_lapangan, sb.nama_status,
            COALESCE((SELECT SUM(x.jumlah_bayar) FROM pembayaran x
                      WHERE x.id_booking = b.id AND x.id_status_bayar = 3), 0) AS total_terbayar
        FROM booking b
        JOIN pelanggan p ON p.id = b.id_pelanggan
        JOIN lapangan l ON l.id = b.id_lapangan
        JOIN status_booking sb ON sb.id = b.id_status";

    protected function table(): string
    {
        return 'booking';
    }

    public function search(array $f, int $limit, int $offset): array
    {
        $where = [];
        $p = [];
        if (!empty($f['q'])) {
            $where[] = '(b.kode_booking LIKE :q1 OR p.nama LIKE :q2)';
            $p['q1'] = $p['q2'] = '%' . $f['q'] . '%';
        }
        if (!empty($f['tanggal_main'])) {
            $where[] = 'b.tanggal_main = :tgl';
            $p['tgl'] = $f['tanggal_main'];
        }
        if (!empty($f['id_status'])) {
            $where[] = 'b.id_status = :st';
            $p['st']  = (int) $f['id_status'];
        }
        if (!empty($f['id_lapangan'])) {
            $where[] = 'b.id_lapangan = :lap';
            $p['lap'] = (int) $f['id_lapangan'];
        }
        if (!empty($f['id_pelanggan'])) {
            $where[] = 'b.id_pelanggan = :pel';
            $p['pel'] = (int) $f['id_pelanggan'];
        }

        $sql = self::DETAIL . ($where ? ' WHERE ' . implode(' AND ', $where) : '') . ' ORDER BY b.id DESC';
        return $this->paginate($sql, $p, $limit, $offset);
    }

    public function findDetail(int $id): ?array
    {
        $row = $this->run(self::DETAIL . ' WHERE b.id = :id', ['id' => $id])->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    public function findLapangan(int $id): ?array
    {
        $row = $this->run('SELECT id, nama_lapangan, harga_per_jam, status FROM lapangan WHERE id = :id', ['id' => $id])
            ->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    public function pelangganExists(int $id): bool
    {
        return $this->exists('pelanggan', $id);
    }
    public function adminExists(int $id): bool
    {
        return $this->exists('user', $id);
    }

    public function hasConflict(int $idLapangan, string $tanggal, string $mulai, string $selesai, int $excludeId = 0): bool
    {
        $sql = 'SELECT COUNT(*) FROM booking
                WHERE id_lapangan = :lap AND tanggal_main = :tgl
                  AND jam_mulai < :selesai AND jam_selesai > :mulai
                  AND id_status <> :batal AND id <> :ex';
        return (int) $this->run($sql, [
            'lap' => $idLapangan,
            'tgl' => $tanggal,
            'selesai' => $selesai,
            'mulai' => $mulai,
            'batal' => BookingStatus::DIBATALKAN,
            'ex' => $excludeId,
        ])->fetchColumn() > 0;
    }
    public function createIfAvailable(array $d): int
    {
        return $this->transaction(function () use ($d) {
            $this->run('SELECT id FROM lapangan WHERE id = :id FOR UPDATE', ['id' => $d['id_lapangan']]);
            if ($this->hasConflict($d['id_lapangan'], $d['tanggal_main'], $d['jam_mulai'], $d['jam_selesai'])) {
                throw new ConflictException('Jadwal lapangan sudah dipesan');
            }
            $this->run('INSERT INTO booking
                (kode_booking, id_pelanggan, id_lapangan, id_admin, id_status, tanggal_main,
                 jam_mulai, jam_selesai, durasi, harga_per_jam, total_harga, catatan)
                VALUES (:kode_booking, :id_pelanggan, :id_lapangan, :id_admin, :id_status, :tanggal_main,
                        :jam_mulai, :jam_selesai, :durasi, :harga_per_jam, :total_harga, :catatan)', [
                'kode_booking' => $d['kode_booking'],
                'id_pelanggan' => $d['id_pelanggan'],
                'id_lapangan' => $d['id_lapangan'],
                'id_admin' => $d['id_admin'],
                'id_status' => $d['id_status'],
                'tanggal_main' => $d['tanggal_main'],
                'jam_mulai' => $d['jam_mulai'],
                'jam_selesai' => $d['jam_selesai'],
                'durasi' => $d['durasi'],
                'harga_per_jam' => $d['harga_per_jam'],
                'total_harga' => $d['total_harga'],
                'catatan' => $d['catatan'],
            ]);
            return (int) $this->conn->lastInsertId();
        });
    }

    public function updateDataIfAvailable(int $id, array $d): void
    {
        $this->transaction(function () use ($id, $d) {
            $this->run('SELECT id FROM lapangan WHERE id = :id FOR UPDATE', ['id' => $d['id_lapangan']]);
            if ($this->hasConflict($d['id_lapangan'], $d['tanggal_main'], $d['jam_mulai'], $d['jam_selesai'], $id)) {
                throw new ConflictException('Jadwal lapangan sudah dipesan');
            }
            $this->run('UPDATE booking SET id_lapangan = :id_lapangan, tanggal_main = :tanggal_main,
                        jam_mulai = :jam_mulai, jam_selesai = :jam_selesai, durasi = :durasi,
                        harga_per_jam = :harga_per_jam, total_harga = :total_harga, catatan = :catatan
                        WHERE id = :id', [
                'id_lapangan' => $d['id_lapangan'],
                'tanggal_main' => $d['tanggal_main'],
                'jam_mulai' => $d['jam_mulai'],
                'jam_selesai' => $d['jam_selesai'],
                'durasi' => $d['durasi'],
                'harga_per_jam' => $d['harga_per_jam'],
                'total_harga' => $d['total_harga'],
                'catatan' => $d['catatan'],
                'id' => $id,
            ]);
        });
    }

    public function updateStatus(int $id, int $idStatus): bool
    {
        return $this->run('UPDATE booking SET id_status = :st WHERE id = :id', ['st' => $idStatus, 'id' => $id])->rowCount() > 0;
    }

    public function cancel(int $id, string $alasan): bool
    {
        return $this->run('UPDATE booking SET id_status = :st, waktu_pembatalan = NOW(), alasan_pembatalan = :alasan
                           WHERE id = :id', ['st' => BookingStatus::DIBATALKAN, 'alasan' => $alasan, 'id' => $id])->rowCount() > 0;
    }

    public function totalTerverifikasi(int $id): float
    {
        return (float) $this->run(
            'SELECT COALESCE(SUM(jumlah_bayar), 0) FROM pembayaran
                                   WHERE id_booking = :id AND id_status_bayar = :st',
            ['id' => $id, 'st' => PaymentStatus::LUNAS]
        )->fetchColumn();
    }

    public function hasPayments(int $id): bool
    {
        return (int) $this->run('SELECT COUNT(*) FROM pembayaran WHERE id_booking = :id', ['id' => $id])->fetchColumn() > 0;
    }
}
