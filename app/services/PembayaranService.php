<?php

require_once __DIR__ . '/../dao/PembayaranDAO.php';

class PembayaranService
{
    private $pembayaranDAO;

    public function __construct($db)
    {
        $this->pembayaranDAO = new \PembayaranDAO($db);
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

        // Satu booking hanya boleh memiliki satu pembayaran
        $existing = $this->pembayaranDAO->getByBookingId(
            $data['id_booking']
        );

        if ($existing) {
            throw new Exception("Booking sudah memiliki data pembayaran");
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

        $idStatus = $this->pembayaranDAO->getStatusId(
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
            'jumlah_bayar' => $booking['total_harga'],
            'tanggal_bayar' => date('Y-m-d H:i:s'),
            'bukti_pembayaran' => $data['bukti_pembayaran'] ?? null,
            'diverifikasi_oleh' => $diverifikasiOleh,
            'tanggal_verifikasi' => $tanggalVerifikasi,
            'catatan' => $data['catatan'] ?? null
        ];

        $id = $this->pembayaranDAO->create($pembayaranData);

        return [
            'id' => $id,
            'id_booking' => (int) $data['id_booking'],
            'kode_booking' => $booking['kode_booking'],
            'jumlah_bayar' => $booking['total_harga'],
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

        $idStatus = $this->pembayaranDAO->getStatusId('Lunas');

        if (!$idStatus) {
            throw new Exception("Status Lunas tidak ditemukan");
        }

        return $this->pembayaranDAO->updateStatus(
            $id,
            $idStatus,
            (int) $data['id_admin'],
            $data['catatan'] ?? null
        );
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

        $idStatus = $this->pembayaranDAO->getStatusId('Ditolak');

        if (!$idStatus) {
            throw new Exception("Status Ditolak tidak ditemukan");
        }

        if (
            !isset($data['catatan']) ||
            trim($data['catatan']) === ''
        ) {
            throw new Exception("Alasan penolakan wajib diisi");
        }

        return $this->pembayaranDAO->updateStatus(
            $id,
            $idStatus,
            (int) $data['id_admin'],
            $data['catatan']
        );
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
}
