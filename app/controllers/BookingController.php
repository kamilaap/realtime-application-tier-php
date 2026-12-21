<?php
require_once __DIR__ . '/../core/Controller.php';
require_once __DIR__ . '/../services/BookingService.php';

class BookingController extends Controller
{
    private BookingService $service;

    public function __construct(PDO $db)
    {
        $this->service = new BookingService($db);
    }

    public function index(): void
    {
        [$limit, $offset] = $this->paging();
        $this->handle(function () use ($limit, $offset) {
            $r = $this->service->list(
                $this->filters(['q', 'tanggal_main', 'id_status', 'id_lapangan', 'id_pelanggan']),
                $limit,
                $offset
            );
            $this->meta = ['has_more' => $r['has_more'], 'limit' => $limit, 'offset' => $offset];
            return $r['items'];
        }, 200, 'Data booking berhasil diambil');
    }

    public function availability(): void
    {
        $this->handle(fn() => $this->service->cekKetersediaan($_GET), 200, 'Pengecekan ketersediaan berhasil');
    }

    public function show($id): void
    {
        $this->handle(fn() => $this->service->get((int) $id), 200, 'Detail booking berhasil diambil');
    }

    public function store(): void
    {
        $this->handle(fn() => $this->service->create($this->input()), 201, 'Booking berhasil dibuat');
    }

    public function update($id): void
    {
        $this->handle(fn() => $this->service->update((int) $id, $this->input()), 200, 'Booking berhasil diperbarui');
    }

    public function updateStatus($id): void
    {
        $this->handle(function () use ($id) {
            $in = $this->input();
            if (!isset($in['id_status'])) {
                throw new ValidationException('id_status wajib diisi');
            }
            return $this->service->updateStatus((int) $id, (int) $in['id_status'], $in['alasan_pembatalan'] ?? null);
        }, 200, 'Status booking berhasil diperbarui');
    }

    public function cancel($id): void
    {
        $this->handle(function () use ($id) {
            $in = $this->input();
            return $this->service->cancel((int) $id, $in['alasan_pembatalan'] ?? null);
        }, 200, 'Booking berhasil dibatalkan');
    }

    public function destroy($id): void
    {
        $this->handle(function () use ($id) {
            $this->service->delete((int) $id);
            return null;
        }, 200, 'Booking berhasil dihapus');
    }
}
