<?php
require_once __DIR__ . '/../core/Controller.php';
require_once __DIR__ . '/../services/PembayaranService.php';

class PembayaranController extends Controller
{
    private PembayaranService $service;

    public function __construct(PDO $db)
    {
        $this->service = new PembayaranService($db);
    }

    public function index(): void
    {
        [$limit, $offset] = $this->paging();
        $this->handle(function () use ($limit, $offset) {
            $r = $this->service->list(
                $this->filters(['q', 'id_status_bayar', 'id_booking', 'jenis_pembayaran']),
                $limit,
                $offset
            );
            $this->meta = ['has_more' => $r['has_more'], 'limit' => $limit, 'offset' => $offset];
            return $r['items'];
        }, 200, 'Data pembayaran berhasil diambil');
    }

    public function show($id): void
    {
        $this->handle(fn() => $this->service->get((int) $id), 200, 'Detail pembayaran berhasil diambil');
    }

    public function ringkasan($idBooking): void
    {
        $this->handle(fn() => $this->service->ringkasan((int) $idBooking), 200, 'Ringkasan pembayaran booking berhasil diambil');
    }

    public function store(): void
    {
        $this->handle(fn() => $this->service->create($this->input()), 201, 'Pembayaran berhasil dicatat');
    }

    public function update($id): void
    {
        $this->handle(fn() => $this->service->update((int) $id, $this->input()), 200, 'Pembayaran berhasil diperbarui');
    }

    public function verifikasi($id): void
    {
        $this->handle(fn() => $this->service->verifikasi((int) $id, $this->input()), 200, 'Pembayaran berhasil diverifikasi');
    }

    public function tolak($id): void
    {
        $this->handle(fn() => $this->service->tolak((int) $id, $this->input()), 200, 'Pembayaran ditolak');
    }

    public function destroy($id): void
    {
        $this->handle(function () use ($id) {
            $this->service->delete((int) $id);
            return null;
        }, 200, 'Pembayaran berhasil dihapus');
    }
}
