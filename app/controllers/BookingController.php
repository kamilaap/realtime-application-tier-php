<?php


class BookingController extends Controller
{
    private $bookingService;

    public function __construct()
    {
        $db = (new Database())->getConnection();
        $this->bookingService = new BookingService($db);
    }

    // GET: Menampilkan seluruh booking
    public function index()
    {
        try {
            $data = $this->bookingService->getAllBooking();

            $this->success($data, 'Data booking berhasil diambil');
        } catch (Exception $e) {
            $this->error($e->getMessage(), 500);
        }
    }

    // GET: Menampilkan detail booking
    public function show($id)
    {
        try {
            $data = $this->bookingService->getBookingById($id);

            $this->success($data, 'Detail booking berhasil diambil');
        } catch (Exception $e) {
            $status = $e->getMessage() === 'Data booking tidak ditemukan'
                ? 404 : 400;

            $this->error($e->getMessage(), $status);
        }
    }

    // POST: Membuat booking baru
    public function create()
    {
        try {
            $input = $this->getJsonInput();

            if (!is_array($input)) {
                throw new Exception('Format JSON tidak valid');
            }

            $result = $this->bookingService->createBooking($input);


            $this->success($result, 'Booking berhasil dibuat', 201);
        } catch (Exception $e) {
            $this->error($e->getMessage(), 400);
        }
    }

    // PUT: Mengubah status booking
    public function updateStatus($id)
    {
        try {
            $input = $this->getJsonInput();

            if (!is_array($input) || !isset($input['id_status'])) {
                throw new Exception('ID status wajib diisi');
            }

            $this->bookingService->updateBookingStatus(
                $id,
                $input['id_status']
            );

            $this->success(null, 'Status booking berhasil diperbarui');
        } catch (Exception $e) {
            $this->error($e->getMessage(), 400);
        }
    }

    // PUT: Mengedit booking
    public function update($id)
    {
        try {
            $input = $this->getJsonInput();
            if (!is_array($input)) {
                throw new Exception('Format JSON tidak valid');
            }
            $this->bookingService->updateBooking($id, $input);
            $this->success(null, 'Booking berhasil diperbarui');
        } catch (Exception $e) {
            $this->error($e->getMessage(), 400);
        }
    }

    // DELETE: Membatalkan booking
    public function delete($id)
    {
        try {
            $input = $this->getJsonInput();
            $this->bookingService->cancelBooking($id, $input['alasan'] ?? null);
            $this->success(null, 'Booking berhasil dibatalkan');
        } catch (Exception $e) {
            $this->error($e->getMessage(), 400);
        }
    }
}