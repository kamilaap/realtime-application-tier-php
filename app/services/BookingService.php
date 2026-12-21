<?php
require_once __DIR__ . '/../dao/BookingDAO.php';
require_once __DIR__ . '/WebSocketService.php';
require_once __DIR__ . '/PaymentType.php';

class BookingService
{
    private const JAM_BUKA = 8 * 3600;
    private const JAM_TUTUP = 22 * 3600;
    private const DURASI_MAKS = 8;

    private BookingDAO $dao;
    private WebSocketService $ws;

    public function __construct(PDO $db)
    {
        $this->dao = new BookingDAO($db);
        $this->ws = new WebSocketService();
    }

    public function list(array $filters, int $limit, int $offset): array
    {
        return $this->dao->search($filters, $limit, $offset);
    }

    public function get(int $id): array
    {
        return $this->mustFind($id);
    }

    public function cekKetersediaan(array $q): array
    {
        $lap = $this->requireLapangan((int) ($q['id_lapangan'] ?? 0));
        $j = $this->parseJadwal($q);
        $this->assertNotPast($j);
        $harga = (float) $lap['harga_per_jam'];
        $bentrok = $this->dao->hasConflict((int) $lap['id'], $j['tanggal'], $j['mulai'], $j['selesai'], (int) ($q['exclude_id'] ?? 0));
        return [
            'tersedia' => !$bentrok,
            'jam_selesai' => $j['selesai'],
            'harga_per_jam' => $harga,
            'total_harga' => $harga * $j['durasi'],
        ];
    }

    public function create(array $in): array
    {
        foreach (['id_pelanggan', 'id_lapangan', 'id_admin', 'tanggal_main', 'jam_mulai', 'durasi'] as $f) {
            if (!isset($in[$f]) || $in[$f] === '') {
                throw new ValidationException("Field $f wajib diisi");
            }
        }
        if (!$this->dao->pelangganExists((int) $in['id_pelanggan'])) {
            throw new NotFoundException('Pelanggan tidak ditemukan');
        }
        if (!$this->dao->adminExists((int) $in['id_admin'])) {
            throw new NotFoundException('Admin tidak ditemukan');
        }
        $lap = $this->requireLapangan((int) $in['id_lapangan']);
        $j = $this->parseJadwal($in);
        $this->assertNotPast($j);

        $harga = (float) $lap['harga_per_jam'];
        $id = $this->dao->createIfAvailable([
            'kode_booking' => 'BGR-' . date('YmdHis') . '-' . random_int(1000, 9999),
            'id_pelanggan' => (int) $in['id_pelanggan'],
            'id_lapangan' => (int) $lap['id'],
            'id_admin' => (int) $in['id_admin'],
            'id_status' => BookingStatus::MENUNGGU,
            'tanggal_main' => $j['tanggal'],
            'jam_mulai' => $j['mulai'],
            'jam_selesai' => $j['selesai'],
            'durasi' => $j['durasi'],
            'harga_per_jam' => $harga,
            'total_harga' => $harga * $j['durasi'],
            'catatan' => $this->nullIfEmpty($in['catatan'] ?? null),
        ]);

        $detail = $this->dao->findDetail($id);
        $this->ws->emit('booking.created', $this->ringkas($detail));
        return $detail;
    }

    public function update(int $id, array $in): array
    {
        $cur = $this->mustFind($id);
        $status = (int) $cur['id_status'];
        if (!in_array($status, [BookingStatus::MENUNGGU, BookingStatus::DIKONFIRMASI], true)) {
            throw new ConflictException("Booking berstatus {$cur['nama_status']} tidak dapat diubah");
        }

        $idLap = (int) ($in['id_lapangan'] ?? $cur['id_lapangan']);
        $j = $this->parseJadwal([
            'tanggal_main' => $in['tanggal_main'] ?? $cur['tanggal_main'],
            'jam_mulai' => $in['jam_mulai'] ?? $cur['jam_mulai'],
            'durasi' => $in['durasi'] ?? $cur['durasi'],
        ]);
        $lapChanged = $idLap !== (int) $cur['id_lapangan'];
        $jadwalChanged = $lapChanged || $j['tanggal'] !== $cur['tanggal_main']
            || $j['mulai'] !== $cur['jam_mulai'] || $j['durasi'] !== (int) $cur['durasi'];

        if ($jadwalChanged) {
            $this->assertNotPast($j);
        }
        $lap = $lapChanged ? $this->requireLapangan($idLap) : $this->dao->findLapangan($idLap);
        $harga = ($lapChanged || $j['durasi'] !== (int) $cur['durasi'])
            ? (float) $lap['harga_per_jam'] : (float) $cur['harga_per_jam'];
        $total = $harga * $j['durasi'];

        if ($total + 0.009 < $this->dao->totalTerverifikasi($id)) {
            throw new ConflictException('Total baru lebih kecil dari pembayaran yang sudah terverifikasi');
        }

        $this->dao->updateDataIfAvailable($id, [
            'id_lapangan' => $idLap,
            'tanggal_main' => $j['tanggal'],
            'jam_mulai' => $j['mulai'],
            'jam_selesai' => $j['selesai'],
            'durasi' => $j['durasi'],
            'harga_per_jam' => $harga,
            'total_harga' => $total,
            'catatan' => array_key_exists('catatan', $in) ? $this->nullIfEmpty($in['catatan']) : $cur['catatan'],
        ]);

        $detail = $this->dao->findDetail($id);
        $this->ws->emit('booking.updated', $this->ringkas($detail));
        return $detail;
    }

    public function updateStatus(int $id, int $to, ?string $alasan = null): array
    {
        if (!in_array($to, [1, 2, 3, 4], true)) {
            throw new ValidationException('Status booking tidak valid');
        }
        if ($to === BookingStatus::DIBATALKAN) {
            return $this->cancel($id, $alasan);
        }
        $cur = $this->mustFind($id);
        $from = (int) $cur['id_status'];
        if (!in_array($to, BookingStatus::TRANSISI[$from] ?? [], true)) {
            throw new ConflictException("Status tidak dapat diubah dari {$cur['nama_status']} ke status tujuan");
        }
        $bayar = $this->dao->totalTerverifikasi($id);
        $total = (float) $cur['total_harga'];
        if ($to === BookingStatus::DIKONFIRMASI && $bayar + 0.009 < PaymentType::minDp($total)) {
            throw new ConflictException('Konfirmasi booking membutuhkan DP terverifikasi minimal ' . PaymentRule::DP_MIN_PERCENT . '%');
        }
        if ($to === BookingStatus::SELESAI && $bayar + 0.009 < $total) {
            throw new ConflictException('Booking belum lunas, tidak dapat diselesaikan');
        }

        $this->dao->updateStatus($id, $to);
        $detail = $this->dao->findDetail($id);
        $this->ws->emit('booking.updated', $this->ringkas($detail));
        return $detail;
    }

    public function cancel(int $id, ?string $alasan): array
    {
        $alasan = trim((string) $alasan);
        if ($alasan === '') {
            throw new ValidationException('Alasan pembatalan wajib diisi');
        }
        $cur = $this->mustFind($id);
        if (!in_array(BookingStatus::DIBATALKAN, BookingStatus::TRANSISI[(int) $cur['id_status']] ?? [], true)) {
            throw new ConflictException("Booking berstatus {$cur['nama_status']} tidak dapat dibatalkan");
        }
        $this->dao->cancel($id, $alasan);
        $detail = $this->dao->findDetail($id);
        $this->ws->emit('booking.cancelled', $this->ringkas($detail) + ['alasan_pembatalan' => $alasan]);
        return $detail;
    }

    public function delete(int $id): void
    {
        $cur = $this->mustFind($id);
        if ((int) $cur['id_status'] !== BookingStatus::MENUNGGU || $this->dao->hasPayments($id)) {
            throw new ConflictException('Hanya booking berstatus Menunggu tanpa pembayaran yang dapat dihapus. Gunakan pembatalan.');
        }
        $this->dao->deleteById($id);
        $this->ws->emit('booking.deleted', ['id' => $id, 'kode_booking' => $cur['kode_booking']]);
    }

    private function mustFind(int $id): array
    {
        $b = $id > 0 ? $this->dao->findDetail($id) : null;
        if (!$b) {
            throw new NotFoundException('Data booking tidak ditemukan');
        }
        return $b;
    }

    private function requireLapangan(int $id): array
    {
        $lap = $id > 0 ? $this->dao->findLapangan($id) : null;
        if (!$lap) {
            throw new NotFoundException('Lapangan tidak ditemukan');
        }
        if (strcasecmp($lap['status'], 'Tersedia') !== 0) {
            throw new ConflictException("Lapangan sedang berstatus {$lap['status']}");
        }
        return $lap;
    }
    private function parseJadwal(array $in): array
    {
        $tgl = (string) ($in['tanggal_main'] ?? '');
        $d = DateTime::createFromFormat('Y-m-d', $tgl);
        if (!$d || $d->format('Y-m-d') !== $tgl) {
            throw new ValidationException('Format tanggal harus YYYY-MM-DD');
        }
        if (!preg_match('/^([01]\d|2[0-3]):([0-5]\d)(?::([0-5]\d))?$/', (string) ($in['jam_mulai'] ?? ''), $m)) {
            throw new ValidationException('Format jam harus HH:MM atau HH:MM:SS');
        }
        $durasi = filter_var($in['durasi'] ?? null, FILTER_VALIDATE_INT);
        if ($durasi === false || $durasi < 1) {
            throw new ValidationException('Durasi minimal 1 jam');
        }
        if ($durasi > self::DURASI_MAKS) {
            throw new ValidationException('Durasi maksimal ' . self::DURASI_MAKS . ' jam');
        }
        $mulai = (int) $m[1] * 3600 + (int) $m[2] * 60 + (int) ($m[3] ?? 0);
        $selesai = $mulai + $durasi * 3600;
        if ($mulai < self::JAM_BUKA || $selesai > self::JAM_TUTUP) {
            throw new ValidationException('Jam operasional adalah 08:00 sampai 22:00');
        }
        return [
            'tanggal' => $tgl,
            'durasi' => $durasi,
            'mulai' => gmdate('H:i:s', $mulai),
            'selesai' => gmdate('H:i:s', $selesai),
            'mulaiDetik' => $mulai,
        ];
    }

    private function assertNotPast(array $j): void
    {
        $today = date('Y-m-d');
        if ($j['tanggal'] < $today) {
            throw new ValidationException('Tanggal booking tidak boleh di masa lalu');
        }
        $now = (int) date('G') * 3600 + (int) date('i') * 60;
        if ($j['tanggal'] === $today && $j['mulaiDetik'] < $now) {
            throw new ValidationException('Jam mulai sudah terlewat');
        }
    }

    private function nullIfEmpty($v): ?string
    {
        $v = trim((string) $v);
        return $v === '' ? null : $v;
    }

    private function ringkas(array $b): array
    {
        return array_intersect_key($b, array_flip([
            'id',
            'kode_booking',
            'id_pelanggan',
            'nama_pelanggan',
            'id_lapangan',
            'nama_lapangan',
            'tanggal_main',
            'jam_mulai',
            'jam_selesai',
            'id_status',
            'nama_status',
            'total_harga',
        ]));
    }
}
