<?php

class BookingService
{
    private $bookingDAO;

    public function __construct($db)
    {
        $this->bookingDAO = new Booking($db);
    }

    // Mengambil semua booking
    public function getAllBooking()
    {
        return $this->bookingDAO->getAll();
    }

    // Mengambil booking berdasarkan ID
    public function getBookingById($id)
    {
        if (!is_numeric($id) || $id <= 0) {
            throw new Exception("ID booking tidak valid");
        }

        $booking = $this->bookingDAO->getById($id);

        if (!$booking) {
            throw new Exception("Data booking tidak ditemukan");
        }

        return $booking;
    }

    // Membuat booking baru
    public function createBooking($data)
    {
        $booking = $this->siapkan($data);
        $booking['kode_booking'] = 'BGR-' . date('YmdHis') . '-' . random_int(100, 999);
        $booking['id_status'] = StatusBooking::MENUNGGU;

        $id = $this->bookingDAO->create($booking);

        $this->notifyRealTime('booking.created', ['id_booking' => (int) $id,
            'kode_booking' => $booking['kode_booking']]);

        return ['id' => $id, 'kode_booking' => $booking['kode_booking'],
                'total_harga' => $booking['total_harga']];
    }

    public function updateBooking($id, $data)
    {
        $lama = $this->getBookingById($id);
        if (!in_array((int) $lama['id_status'], [StatusBooking::MENUNGGU, StatusBooking::DIKONFIRMASI])) {
            throw new Exception('Booking selesai/dibatalkan tidak bisa diedit');
        }

        $baru = $this->siapkan($data + $lama, $id);
        if ($this->bookingDAO->adaPembayaran($id)
            && (float) $baru['total_harga'] !== (float) $lama['total_harga']) {
            throw new Exception('Total harga tidak boleh berubah karena sudah ada pembayaran');
        }

        $this->bookingDAO->update($id, $baru);
        $this->notifyRealTime('booking.updated', ['id_booking' => (int) $id]);
    }

    // Booking tidak dihapus permanen agar riwayat pembayaran tetap ada
    public function cancelBooking($id, $alasan = null)
    {
        $booking = $this->getBookingById($id);
        if (!in_array((int) $booking['id_status'], [StatusBooking::MENUNGGU, StatusBooking::DIKONFIRMASI])) {
            throw new Exception('Booking selesai/dibatalkan tidak bisa dibatalkan');
        }
        $this->bookingDAO->cancel($id, $alasan);
        $this->notifyRealTime('booking.cancelled', ['id_booking' => (int) $id]);
    }

    // Validasi bersama untuk tambah dan edit
    private function siapkan($data, $kecualiId = 0)
    {
        $required = [
            'id_pelanggan',
            'id_lapangan',
            'id_admin',
            'tanggal_main',
            'jam_mulai',
            'durasi'
        ];

        foreach ($required as $field) {
            if (!isset($data[$field]) || $data[$field] === '') {
                throw new Exception("Field $field wajib diisi");
            }
        }

        $durasi = (int) $data['durasi'];

        if ($durasi < 1) {
            throw new Exception("Durasi minimal 1 jam");
        }

        $tanggal = DateTime::createFromFormat(
            'Y-m-d',
            $data['tanggal_main']
        );

        if (!$tanggal || $tanggal->format('Y-m-d') !== $data['tanggal_main']) {
            throw new Exception("Format tanggal harus YYYY-MM-DD");
        }

        if ($data['tanggal_main'] < date('Y-m-d')) {
            throw new Exception("Tanggal booking tidak boleh di masa lalu");
        }

        $mulai = strtotime($data['jam_mulai']);

        if ($mulai === false || date('H:i:s', $mulai) !== $data['jam_mulai']) {
            throw new Exception("Format jam harus HH:MM:SS");
        }

        $jamMulai = new DateTime($data['jam_mulai']);
        $jamSelesai = clone $jamMulai;
        $jamSelesai->modify("+{$durasi} hours");

        $batasAwal = new DateTime('08:00:00');
        $batasAkhir = new DateTime('22:00:00');

        if ($jamMulai < $batasAwal || $jamSelesai > $batasAkhir) {
            throw new Exception("Jam operasional adalah 08:00 sampai 22:00");
        }

        // Mengambil harga lapangan dari database
        $lapangan = $this->bookingDAO->getLapanganById(
            $data['id_lapangan']
        );

        if (!$lapangan) {
            throw new Exception("Data lapangan tidak ditemukan");
        }

        $harga = (float) $lapangan['harga_per_jam'];

        if ($harga <= 0) {
            throw new Exception("Harga lapangan tidak valid");
        }

        $totalHarga = $harga * $durasi;

        $jamMulaiString = $jamMulai->format('H:i:s');
        $jamSelesaiString = $jamSelesai->format('H:i:s');

        if (!$this->bookingDAO->checkAvailability(
            $data['id_lapangan'], $data['tanggal_main'],
            $jamMulaiString, $jamSelesaiString, $kecualiId
        )) {
            throw new Exception('Jadwal lapangan sudah dipesan');
        }

        return [
            'id_pelanggan' => $data['id_pelanggan'],
            'id_lapangan' => $data['id_lapangan'],
            'id_admin' => $data['id_admin'],
            'tanggal_main' => $data['tanggal_main'],
            'jam_mulai' => $jamMulaiString,
            'jam_selesai' => $jamSelesaiString,
            'durasi' => $durasi,
            'harga_per_jam' => $harga,
            'total_harga' => $totalHarga,
            'catatan' => $data['catatan'] ?? null
        ];
    }

    // Mengubah status booking
    public function updateBookingStatus($id, $idStatus)
    {
        if (!is_numeric($id) || $id <= 0) {
            throw new Exception("ID booking tidak valid");
        }

        if (!is_numeric($idStatus) || $idStatus <= 0) {
            throw new Exception("Status booking tidak valid");
        }

        $booking = $this->getBookingById($id);

        // Dikonfirmasi hanya lewat pembayaran, Dibatalkan lewat DELETE
        if ((int) $idStatus !== StatusBooking::SELESAI
            || (int) $booking['id_status'] !== StatusBooking::DIKONFIRMASI) {
            throw new Exception('Hanya booking Dikonfirmasi yang bisa ditandai Selesai');
        }
        if ($this->bookingDAO->totalDibayar($id) < (float) $booking['total_harga']) {
            throw new Exception('Pembayaran belum lunas');
        }

        $this->bookingDAO->updateStatus($id, StatusBooking::SELESAI);
        $this->notifyRealTime('booking.status_updated', ['id_booking' => (int) $id]);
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