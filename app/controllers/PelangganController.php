<?php
require_once __DIR__ . '/../core/Controller.php';
require_once __DIR__ . '/../services/PelangganService.php';

class PelangganController extends Controller
{
    private PelangganService $service;

    public function __construct(PDO $db)
    {
        $this->service = new PelangganService($db);
    }

    public function index(): void
    {
        [$limit, $offset] = $this->paging();
        $this->handle(function () use ($limit, $offset) {
            $r = $this->service->list($_GET['q'] ?? null, $limit, $offset);
            $this->meta = ['has_more' => $r['has_more'], 'limit' => $limit, 'offset' => $offset];
            return $r['items'];
        }, 200, 'Data pelanggan berhasil diambil');
    }

    public function show($id): void
    {
        $this->handle(fn() => $this->service->get((int) $id), 200, 'Detail pelanggan berhasil diambil');
    }

    public function store(): void
    {
        $this->handle(fn() => $this->service->create($this->input()), 201, 'Pelanggan berhasil ditambahkan');
    }

    public function update($id): void
    {
        $this->handle(fn() => $this->service->update((int) $id, $this->input()), 200, 'Pelanggan berhasil diperbarui');
    }

    public function destroy($id): void
    {
        $this->handle(function () use ($id) {
            $this->service->delete((int) $id);
            return null;
        }, 200, 'Pelanggan berhasil dihapus');
    }
}
