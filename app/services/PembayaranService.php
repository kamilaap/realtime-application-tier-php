<?php
require_once __DIR__ . '/../config/Constants.php';
require_once __DIR__ . '/../exceptions/AppException.php';
require_once __DIR__ . '/../dao/PembayaranDAO.php';
require_once __DIR__ . '/../dao/BookingDAO.php';
require_once __DIR__ . '/../models/Pembayaran.php';
require_once __DIR__ . '/../models/MetodePembayaran.php';
require_once __DIR__ . '/../models/StatusPembayaran.php';
require_once __DIR__ . '/WebSocketService.php';
require_once __DIR__ . '/PaymentType.php';

class PembayaranService
{
    private PembayaranDAO $dao;
    private BookingDAO $bookingDAO;
    private WebSocketService $ws;

    public function __construct(PDO $db)
    {
        $this->dao = new PembayaranDAO($db);
        $this->bookingDAO = new BookingDAO($db);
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

    public function ringkasan(int $idBooking): array
    {
        $r = $this->dao->ringkasan($idBooking);
        if (!$r) {
            throw new NotFoundException('Booking tidak ditemukan');
        }
        $total = (float) $r['total_harga'];
        $ver = (float) $r['terverifikasi'];
        return [
            'id_booking' => $idBooking,
            'total_harga' => $total,
            'terverifikasi' => $ver,
            'sisa' => max(0, $total - $ver),
            'minimal_dp' => PaymentType::minDp($total),
            'menunggu_verifikasi' => (int) $r['jml_menunggu'],
            'lunas' => $ver + 0.009 >= $total,
            'pembayaran' => $this->dao->listByBooking($idBooking),
        ];
    }

    public function create(array $in): array
    {
        foreach (['id_booking', 'jenis_pembayaran', 'id_metode'] as $f) {
            if (!isset($in[$f]) || $in[$f] === '') {
                throw new ValidationException("Field $f wajib diisi");
            }
        }
        $idBooking = (int) $in['id_booking'];
        $type = PaymentType::create((string) $in['jenis_pembayaran']);

        $id = $this->dao->transaction(function () use ($in, $idBooking, $type) {
    if (!$this->dao->lockBooking($idBooking)) {
        throw new NotFoundException('Booking tidak ditemukan');
    }
    $belum = $this->dao->findBelumBayar($idBooking);
    $data = $this->prepare($idBooking, $type, $in, $belum ?? 0);

    if ($belum !== null) {
        $this->dao->update($belum, $data); // status jadi Menunggu Verifikasi
        return $belum;
    }
    return $this->dao->insert($data);
});

        $detail = $this->dao->findDetail($id);
        $this->ws->emit('payment.created', $this->ringkas($detail));
        return $detail;
    }

    public function update(int $id, array $in): array
    {
        $cur = $this->mustFind($id);

        $status = StatusPembayaran::fromArray([
            'id' => $cur['id_status_bayar'],
            'nama_status' => $cur['nama_status_bayar'],
        ]);
        if (!$status->bisaDiedit()) {
            throw new ConflictException('Pembayaran dengan status ' . $status->getNamaStatus() . ' tidak dapat diubah');
        }

        $idBooking = (int) $cur['id_booking'];
        $merged = [
            'jenis_pembayaran' => $in['jenis_pembayaran'] ?? $cur['jenis_pembayaran'] ?? 'Pelunasan',
            'id_metode' => $in['id_metode'] ?? $cur['id_metode'],
            'jumlah_bayar' => array_key_exists('jumlah_bayar', $in) ? $in['jumlah_bayar'] : $cur['jumlah_bayar'],
            'bukti_pembayaran' => array_key_exists('bukti_pembayaran', $in) ? $in['bukti_pembayaran'] : $cur['bukti_pembayaran'],
            'catatan' => array_key_exists('catatan', $in) ? $in['catatan'] : $cur['catatan'],
        ];
        $type = PaymentType::create((string) $merged['jenis_pembayaran']);

        $this->dao->transaction(function () use ($id, $idBooking, $type, $merged) {
            $this->dao->lockBooking($idBooking);
            $this->dao->update($id, $this->prepare($idBooking, $type, $merged, $id));
        });

        $detail = $this->dao->findDetail($id);
        $this->ws->emit('payment.updated', $this->ringkas($detail));
        return $detail;
    }

    public function verifikasi(int $id, array $in): array
    {
        $idAdmin = $this->requireAdmin($in);
        $catatan = $this->nullIfEmpty($in['catatan'] ?? null);

        [$dikonfirmasi, $idBooking] = $this->dao->transaction(function () use ($id, $idAdmin, $catatan) {
            $p = $this->mustFind($id);
            $this->dao->lockBooking((int) $p['id_booking']);
            $p = $this->mustFind($id);

            $status = StatusPembayaran::fromArray([
                'id' => $p['id_status_bayar'],
                'nama_status' => $p['nama_status_bayar'],
            ]);
            if (!$status->isMenungguVerifikasi()) {
                throw new ConflictException('Hanya pembayaran berstatus Menunggu Verifikasi yang dapat diverifikasi');
            }

            $r = $this->dao->ringkasan((int) $p['id_booking']);
            if ((int) $r['id_status'] === BookingStatus::DIBATALKAN) {
                throw new ConflictException('Booking sudah dibatalkan');
            }
            $total = (float) $r['total_harga'];
            $bayar = (float) $r['terverifikasi'] + (float) $p['jumlah_bayar'];
            if ($bayar > $total + 0.009) {
                throw new ConflictException('Total pembayaran melebihi tagihan booking');
            }

            $this->dao->markVerified($id, $idAdmin, $catatan);

            $konfirmasi = false;
            if ((int) $r['id_status'] === BookingStatus::MENUNGGU && $bayar + 0.009 >= PaymentType::minDp($total)) {
                $this->bookingDAO->updateStatus((int) $p['id_booking'], BookingStatus::DIKONFIRMASI);
                $konfirmasi = true;
            }
            return [$konfirmasi, (int) $p['id_booking']];
        });

        $detail = $this->mustFind($id);
        $this->ws->emit('payment.verified', $this->ringkas($detail));
        if ($dikonfirmasi) {
            $this->ws->emit('booking.updated', [
                'id' => $idBooking,
                'kode_booking' => $detail['kode_booking'],
                'id_status' => BookingStatus::DIKONFIRMASI,
                'nama_status' => 'Dikonfirmasi',
            ]);
        }
        $detail['booking_dikonfirmasi'] = $dikonfirmasi;
        return $detail;
    }

    public function tolak(int $id, array $in): array
    {
        $idAdmin = $this->requireAdmin($in);
        $alasan = trim((string) ($in['catatan'] ?? ''));
        if ($alasan === '') {
            throw new ValidationException('Alasan penolakan wajib diisi pada field catatan');
        }

        $this->dao->transaction(function () use ($id, $idAdmin, $alasan) {
            $p = $this->mustFind($id);
            $this->dao->lockBooking((int) $p['id_booking']);
            $p = $this->mustFind($id);

            $status = StatusPembayaran::fromArray([
                'id' => $p['id_status_bayar'],
                'nama_status' => $p['nama_status_bayar'],
            ]);
            if (!$status->isMenungguVerifikasi()) {
                throw new ConflictException('Hanya pembayaran berstatus Menunggu Verifikasi yang dapat ditolak');
            }
            $this->dao->markRejected($id, $idAdmin, $alasan);
        });

        $detail = $this->mustFind($id);
        $this->ws->emit('payment.rejected', $this->ringkas($detail) + ['catatan' => $alasan]);
        return $detail;
    }

    public function delete(int $id): void
    {
        $p = $this->mustFind($id);
        $status = StatusPembayaran::fromArray([
            'id' => $p['id_status_bayar'],
            'nama_status' => $p['nama_status_bayar'],
        ]);
        if ($status->isLunas()) {
            throw new ConflictException('Pembayaran yang sudah terverifikasi tidak dapat dihapus');
        }
        $this->dao->deleteById($id);
        $this->ws->emit('payment.deleted', [
            'id' => $id,
            'id_booking' => (int) $p['id_booking'],
            'kode_booking' => $p['kode_booking'],
        ]);
    }

    private function prepare(int $idBooking, PaymentType $type, array $in, int $excludeId = 0): array
    {
        $r = $this->dao->ringkasan($idBooking, $excludeId);
        if (!$r) {
            throw new NotFoundException('Booking tidak ditemukan');
        }
        if (in_array((int) $r['id_status'], [BookingStatus::SELESAI, BookingStatus::DIBATALKAN], true)) {
            throw new ConflictException('Booking yang sudah selesai atau dibatalkan tidak dapat menerima pembayaran');
        }
        if ((int) $r['jml_menunggu'] > 0) {
            throw new ConflictException('Masih ada pembayaran yang menunggu verifikasi untuk booking ini');
        }

        $jumlahIn = (isset($in['jumlah_bayar']) && $in['jumlah_bayar'] !== '') ? (float) $in['jumlah_bayar'] : null;
        if ($jumlahIn !== null && $jumlahIn <= 0) {
            throw new ValidationException('Jumlah bayar harus lebih dari 0');
        }
        $jumlah = $type->validate($r, $jumlahIn);       // aturan DP / Pelunasan (polymorphism)

        $row = $this->dao->findMetode((int) $in['id_metode']);
        if (!$row) {
            throw new NotFoundException('Metode pembayaran tidak ditemukan');
        }
        $metode = MetodePembayaran::fromArray($row);

        $pembayaran = new Pembayaran(
            $idBooking,
            $type->jenis(),
            $metode->getId(),
            $jumlah,
            isset($in['bukti_pembayaran']) ? (string) $in['bukti_pembayaran'] : null,
            isset($in['catatan']) ? (string) $in['catatan'] : null
        );
        if ($metode->wajibBukti()) {
            $pembayaran->validasiBukti($metode->getNamaMetode());
        }

        return $pembayaran->toDbArray();
    }

    private function requireAdmin(array $in): int
    {
        $idAdmin = (int) ($in['id_admin'] ?? 0);
        if ($idAdmin <= 0 || !$this->dao->adminExists($idAdmin)) {
            throw new ValidationException('id_admin tidak valid');
        }
        return $idAdmin;
    }

    private function mustFind(int $id): array
    {
        $p = $id > 0 ? $this->dao->findDetail($id) : null;
        if (!$p) {
            throw new NotFoundException('Data pembayaran tidak ditemukan');
        }
        return $p;
    }

    private function nullIfEmpty($v): ?string
    {
        $v = trim((string) $v);
        return $v === '' ? null : $v;
    }

    private function ringkas(array $p): array
    {
        return array_intersect_key($p, array_flip([
            'id',
            'id_booking',
            'kode_booking',
            'nama_pelanggan',
            'jenis_pembayaran',
            'jumlah_bayar',
            'nama_metode',
            'id_status_bayar',
            'nama_status_bayar',
        ]));
    }
}
