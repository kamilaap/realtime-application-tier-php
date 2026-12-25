<?php
require_once __DIR__ . '/../core/Model.php';
require_once __DIR__ . '/../config/Constants.php';

class PembayaranDAO extends Model
{
    private const DETAIL = "SELECT pb.*, b.kode_booking, b.total_harga, pl.nama AS nama_pelanggan,
            mp.nama_metode, sp.nama_status AS nama_status_bayar
        FROM pembayaran pb
        JOIN booking b ON b.id = pb.id_booking
        JOIN pelanggan pl ON pl.id = b.id_pelanggan
        JOIN metode_pembayaran mp ON mp.id = pb.id_metode
        JOIN status_pembayaran sp ON sp.id = pb.id_status_bayar";

    protected function table(): string
    {
        return 'pembayaran';
    }

    
public function search(
    array $f,
    int $limit,
    int $offset
): array {

    $where = [];
    $params = [];

    if (!empty($f['q'])) {
        $where[] = '(b.kode_booking LIKE :q1 OR pl.nama LIKE :q2)';

        $keyword = '%' . $f['q'] . '%';

        $params['q1'] = $keyword;
        $params['q2'] = $keyword;
    }

    if (!empty($f['id_status_bayar'])) {
        $where[] = 'pb.id_status_bayar = :st';
        $params['st'] = (int) $f['id_status_bayar'];
    }

    if (!empty($f['id_booking'])) {
        $where[] = 'pb.id_booking = :bk';
        $params['bk'] = (int) $f['id_booking'];
    }

    if (!empty($f['jenis_pembayaran'])) {
        $where[] = 'pb.jenis_pembayaran = :jn';
        $params['jn'] = $f['jenis_pembayaran'];
    }

    $sql = self::DETAIL;

    if (!empty($where)) {
        $sql .= ' WHERE ' . implode(' AND ', $where);
    }

    $sql .= ' ORDER BY pb.id DESC';

    return $this->paginate(
        $sql,
        $params,
        $limit,
        $offset
    );
}


    public function findDetail(int $id): ?array
    {
        $row = $this->run(self::DETAIL . ' WHERE pb.id = :id', ['id' => $id])->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    public function findBelumBayar(int $idBooking): ?int
{
    $id = $this->run(
        'SELECT id FROM pembayaran WHERE id_booking = :bk AND id_status_bayar = 1 ORDER BY id LIMIT 1',
        ['bk' => $idBooking]
    )->fetchColumn();
    return $id === false ? null : (int) $id;
}

    public function listByBooking(int $idBooking): array
    {
        return $this->run('SELECT pb.*, mp.nama_metode, sp.nama_status AS nama_status_bayar
                           FROM pembayaran pb
                           JOIN metode_pembayaran mp ON mp.id = pb.id_metode
                           JOIN status_pembayaran sp ON sp.id = pb.id_status_bayar
                           WHERE pb.id_booking = :id ORDER BY pb.id', ['id' => $idBooking])->fetchAll(PDO::FETCH_ASSOC);
    }

    public function lockBooking(int $idBooking): bool
    {
        return (bool) $this->run('SELECT id FROM booking WHERE id = :id FOR UPDATE', ['id' => $idBooking])->fetchColumn();
    }

    public function ringkasan(int $idBooking, int $excludeId = 0): ?array
    {
        $row = $this->run('SELECT b.id, b.total_harga, b.id_status,
                COALESCE(SUM(CASE WHEN pb.id_status_bayar = :lunas THEN pb.jumlah_bayar END), 0) AS terverifikasi,
                COALESCE(SUM(CASE WHEN pb.id_status_bayar = :menunggu THEN 1 END), 0) AS jml_menunggu
            FROM booking b
            LEFT JOIN pembayaran pb ON pb.id_booking = b.id AND pb.id <> :ex
            WHERE b.id = :id
            GROUP BY b.id, b.total_harga, b.id_status', [
            'lunas' => PaymentStatus::LUNAS,
            'menunggu' => PaymentStatus::MENUNGGU_VERIFIKASI,
            'ex' => $excludeId,
            'id' => $idBooking,
        ])->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    public function findMetode(int $id): ?array
    {
        $row = $this->run('SELECT id, nama_metode FROM metode_pembayaran WHERE id = :id', ['id' => $id])->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    public function adminExists(int $id): bool
    {
        return $this->exists('user', $id);
    }

    public function insert(array $d): int
    {
        $this->run('INSERT INTO pembayaran
            (id_booking, jenis_pembayaran, id_metode, id_status_bayar, jumlah_bayar, tanggal_bayar, bukti_pembayaran, catatan)
            VALUES (:id_booking, :jenis, :id_metode, ' . PaymentStatus::MENUNGGU_VERIFIKASI . ', :jumlah, NOW(), :bukti, :catatan)', [
            'id_booking' => $d['id_booking'],
            'jenis' => $d['jenis_pembayaran'],
            'id_metode' => $d['id_metode'],
            'jumlah' => $d['jumlah_bayar'],
            'bukti' => $d['bukti_pembayaran'],
            'catatan' => $d['catatan'],
        ]);
        return (int) $this->conn->lastInsertId();
    }

    public function update(int $id, array $d): void
    {
        $this->run('UPDATE pembayaran SET jenis_pembayaran = :jenis, id_metode = :id_metode, jumlah_bayar = :jumlah,
                    bukti_pembayaran = :bukti, catatan = :catatan, id_status_bayar = ' . PaymentStatus::MENUNGGU_VERIFIKASI . ',
                    tanggal_bayar = NOW(), diverifikasi_oleh = NULL, tanggal_verifikasi = NULL
                    WHERE id = :id', [
            'jenis' => $d['jenis_pembayaran'],
            'id_metode' => $d['id_metode'],
            'jumlah' => $d['jumlah_bayar'],
            'bukti' => $d['bukti_pembayaran'],
            'catatan' => $d['catatan'],
            'id' => $id,
        ]);
    }

    public function markVerified(int $id, int $idAdmin, ?string $catatan): void
    {
        $this->setVerification($id, PaymentStatus::LUNAS, $idAdmin, $catatan);
    }

    public function markRejected(int $id, int $idAdmin, string $catatan): void
    {
        $this->setVerification($id, PaymentStatus::DITOLAK, $idAdmin, $catatan);
    }

    private function setVerification(int $id, int $status, int $idAdmin, ?string $catatan): void
    {
        $this->run(
            'UPDATE pembayaran SET id_status_bayar = :st, diverifikasi_oleh = :adm,
                    tanggal_verifikasi = NOW(), catatan = COALESCE(:cat, catatan) WHERE id = :id',
            ['st' => $status, 'adm' => $idAdmin, 'cat' => $catatan, 'id' => $id]
        );
    }
}
