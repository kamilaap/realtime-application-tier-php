<?php

require_once __DIR__ . '/../dao/BookingDAO.php';

class BookingService
{
    private $bookingDAO;

    public function __construct($db)
    {
        $this->bookingDAO = new \BookingDAO($db);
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

        // Memeriksa ketersediaan jadwal
        $tersedia = $this->bookingDAO->checkAvailability(
            $data['id_lapangan'],
            $data['tanggal_main'],
            $jamMulaiString,
            $jamSelesaiString
        );

        if (!$tersedia) {
            throw new Exception("Jadwal lapangan sudah dipesan");
        }

        // Membuat kode booking
        $kodeBooking = 'BGR-' . date('YmdHis') . '-' . random_int(100, 999);

        $bookingData = [
            'kode_booking' => $kodeBooking,
            'id_pelanggan' => $data['id_pelanggan'],
            'id_lapangan' => $data['id_lapangan'],
            'id_admin' => $data['id_admin'],
            'id_status' => $data['id_status'] ?? 1,
            'tanggal_main' => $data['tanggal_main'],
            'jam_mulai' => $jamMulaiString,
            'jam_selesai' => $jamSelesaiString,
            'durasi' => $durasi,
            'harga_per_jam' => $harga,
            'total_harga' => $totalHarga,
            'catatan' => $data['catatan'] ?? null
        ];

        $id = $this->bookingDAO->create($bookingData);

        return [
            'id' => $id,
            'kode_booking' => $kodeBooking,
            'total_harga' => $totalHarga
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

        $this->getBookingById($id);

        return $this->bookingDAO->updateStatus($id, $idStatus);
    }
}
