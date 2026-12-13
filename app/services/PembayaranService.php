<?php

class PembayaranService
{
    private $pembayaranDAO;
    private $statusPembayaran;

    public function __construct($db)
    {
        $this->pembayaranDAO = new Pembayaran($db);
        $this->statusPembayaran = new StatusPembayaran($db);
    }

    // Mengambil semua pembayaran
    public function getAllPembayaran()
    {
        return $this->pembayaranDAO->getAll();
    }

    // Mengambil pembayaran berdasarkan ID
    public function getPembayaranById($id)
    {
        if (!is_numeric($id) || $id <= 0) {
            throw new Exception("ID pembayaran tidak valid");
        }

        $pembayaran = $this->pembayaranDAO->getById($id);

        if (!$pembayaran) {
            throw new Exception("Data pembayaran tidak ditemukan");
        }

        return $pembayaran;
    }

    // Membuat pembayaran
    public function createPembayaran($data)
    {
        $required = [
            'id_booking',
            'id_metode'
        ];

        foreach ($required as $field) {
            if (!isset($data[$field]) || $data[$field] === '') {
                throw new Exception("Field $field wajib diisi");
            }
        }

        if (
            !is_numeric($data['id_booking']) ||
            $data['id_booking'] <= 0
        ) {
            throw new Exception("ID booking tidak valid");
        }

        if (
            !is_numeric($data['id_metode']) ||
            $data['id_metode'] <= 0
        ) {
            throw new Exception("Metode pembayaran tidak valid");
        }

        // Memeriksa booking
        $booking = $this->pembayaranDAO->getBooking(
            $data['id_booking']
        );

        if (!$booking) {
            throw new Exception("Data booking tidak ditemukan");
        }

        if (in_array((int) $booking['id_status'], [StatusBooking::SELESAI, StatusBooking::DIBATALKAN])) {
            throw new Exception('Booking sudah selesai/dibatalkan');
        }

        // Jumlah dihitung server: DP 50%, lunas, atau pelunasan sisa
        $dibayar = 0;
        foreach ($this->pembayaranDAO->getHistoryByBooking($data['id_booking']) as $p) {
            if ($p['nama_status'] === 'Menunggu Verifikasi') {
                throw new Exception('Masih ada pembayaran menunggu verifikasi');
            }
            if ($p['nama_status'] === 'Lunas') {
                $dibayar += (float) $p['jumlah_bayar'];
            }
        }
        $total = (float) $booking['total_harga'];
        if ($dibayar >= $total) {
            throw new Exception('Booking sudah lunas');
        }
        $jumlah = $total - $dibayar;
        if ($dibayar == 0 && ($data['jenis'] ?? 'lunas') === 'dp') {
            $jumlah = $total / 2;
        }

        // Memeriksa metode pembayaran
        $metode = $this->pembayaranDAO->getMetodeById(
            $data['id_metode']
        );

        if (!$metode) {
            throw new Exception("Metode pembayaran tidak ditemukan");
        }

        // Mengambil status berdasarkan metode
        if ($metode['nama_metode'] === 'Tunai') {
            $namaStatus = 'Lunas';

            if (
                !isset($data['id_admin']) ||
                !is_numeric($data['id_admin']) ||
                $data['id_admin'] <= 0
            ) {
                throw new Exception(
                    "ID admin wajib diisi untuk pembayaran tunai"
                );
            }

            $diverifikasiOleh = (int) $data['id_admin'];
            $tanggalVerifikasi = date('Y-m-d H:i:s');

        } else {
            $namaStatus = 'Menunggu Verifikasi';
            $diverifikasiOleh = null;
            $tanggalVerifikasi = null;
        }

        $idStatus = $this->statusPembayaran->getIdByNama(
            $namaStatus
        );

        if (!$idStatus) {
            throw new Exception(
                "Status pembayaran $namaStatus tidak ditemukan"
            );
        }

        $pembayaranData = [
            'id_booking' => (int) $data['id_booking'],
            'id_metode' => (int) $data['id_metode'],
            'id_status_bayar' => $idStatus,
            'jumlah_bayar' => $jumlah,
            'tanggal_bayar' => date('Y-m-d H:i:s'),
            'bukti_pembayaran' => $data['bukti_pembayaran'] ?? null,
            'diverifikasi_oleh' => $diverifikasiOleh,
            'tanggal_verifikasi' => $tanggalVerifikasi,
            'catatan' => $data['catatan'] ?? null
        ];

        $id = $this->pembayaranDAO->create($pembayaranData);
        if ($namaStatus === 'Lunas') {
            $this->pembayaranDAO->konfirmasiBooking($data['id_booking']);
        }

        $this->notifyRealTime('payment.created', ['id_pembayaran' => (int) $id]);
        if ($namaStatus === 'Lunas') {
            $this->notifyRealTime('booking.status_updated', ['id_booking' => (int) $data['id_booking']]);
        }

        return [
            'id' => $id,
            'id_booking' => (int) $data['id_booking'],
            'kode_booking' => $booking['kode_booking'],
            'jumlah_bayar' => $jumlah,
            'nama_metode' => $metode['nama_metode'],
            'nama_status' => $namaStatus
        ];
    }

    // Memverifikasi pembayaran
    public function verifyPembayaran($id, $data)
    {
        if (
            !isset($data['id_admin']) ||
            !is_numeric($data['id_admin']) ||
            $data['id_admin'] <= 0
        ) {
            throw new Exception("ID admin wajib diisi");
        }

        $pembayaran = $this->getPembayaranById($id);

        if ($pembayaran['nama_status'] !== 'Menunggu Verifikasi') {
            throw new Exception(
                "Pembayaran tidak dalam status Menunggu Verifikasi"
            );
        }

        $idStatus = $this->statusPembayaran->getIdByNama('Lunas');

        if (!$idStatus) {
            throw new Exception("Status Lunas tidak ditemukan");
        }

        $this->pembayaranDAO->updateStatus(
            $id, $idStatus, (int) $data['id_admin'], $data['catatan'] ?? null
        );
        $this->pembayaranDAO->konfirmasiBooking($pembayaran['id_booking']);
        $this->notifyRealTime('payment.verified', ['id_pembayaran' => (int) $id]);
        $this->notifyRealTime('booking.status_updated', ['id_booking' => (int) $pembayaran['id_booking']]);
    }

    // Edit selama belum Lunas; yang Ditolak harus dibuat ulang
    public function updatePembayaran($id, $data)
    {
        $p = $this->getPembayaranById($id);
        if ($p['nama_status'] !== 'Menunggu Verifikasi') {
            throw new Exception('Hanya pembayaran Menunggu Verifikasi yang bisa diedit');
        }
        $data += $p;
        if (!$this->pembayaranDAO->getMetodeById($data['id_metode'])) {
            throw new Exception('Metode pembayaran tidak ditemukan');
        }
        $this->pembayaranDAO->update(
            $id, $data['id_metode'], $data['bukti_pembayaran'], $data['catatan']
        );
        $this->notifyRealTime('payment.updated', ['id_pembayaran' => (int) $id]);
    }

    // Menolak pembayaran
    public function rejectPembayaran($id, $data)
    {
        if (
            !isset($data['id_admin']) ||
            !is_numeric($data['id_admin']) ||
            $data['id_admin'] <= 0
        ) {
            throw new Exception("ID admin wajib diisi");
        }

        $pembayaran = $this->getPembayaranById($id);

        if ($pembayaran['nama_status'] !== 'Menunggu Verifikasi') {
            throw new Exception(
                "Pembayaran tidak dalam status Menunggu Verifikasi"
            );
        }

        $idStatus = $this->statusPembayaran->getIdByNama('Ditolak');

        if (!$idStatus) {
            throw new Exception("Status Ditolak tidak ditemukan");
        }

        if (
            !isset($data['catatan']) ||
            trim($data['catatan']) === ''
        ) {
            throw new Exception("Alasan penolakan wajib diisi");
        }

        $this->pembayaranDAO->updateStatus(
            $id, $idStatus, (int) $data['id_admin'], $data['catatan']
        );
        $this->notifyRealTime('payment.rejected', ['id_pembayaran' => (int) $id, 'catatan' => $data['catatan']]);
    }

    // Riwayat pembayaran berdasarkan booking
    public function getHistoryByBooking($idBooking)
    {
        if (!is_numeric($idBooking) || $idBooking <= 0) {
            throw new Exception("ID booking tidak valid");
        }

        if (!$this->pembayaranDAO->getBooking($idBooking)) {
            throw new Exception("Data booking tidak ditemukan");
        }

        return $this->pembayaranDAO->getHistoryByBooking($idBooking);
    }

    private function notifyRealTime(string $event, array $data): void
    {
        $context = stream_context_create(['http' => [
            'method' => 'POST',
            'header' => "Content-Type: application/json\r\n",
            'content' => json_encode(['event' => $event, 'data' => $data]),
            'timeout' => 3.0,
            'ignore_errors' => true
        ]]);
        @file_get_contents('http://localhost:3000/notify', false, $context);
    }
}