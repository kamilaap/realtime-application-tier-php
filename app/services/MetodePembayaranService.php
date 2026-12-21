<?php
class MetodePembayaranService
{
    private $metode;

    public function __construct($db)
    {
        $this->metode = new MetodePembayaran($db);
    }

    public function getAll()
    {
        return $this->metode->getAll();
    }

    public function getById($id)
    {
        $data = $this->metode->getById($id);
        if (!$data) {
            throw new Exception('Metode pembayaran tidak ditemukan');
        }
        return $data;
    }

    public function create($input)
    {
        $nama = $this->validasiNama($input);
        $id = $this->metode->create($nama);
        $this->notifyRealTime('create', $id);
        return ['id' => $id, 'nama_metode' => $nama];
    }

    public function update($id, $input)
    {
        $this->pastikanBisaDiubah($id);
        $this->metode->update($id, $this->validasiNama($input, $id));
        $this->notifyRealTime('update', $id);
    }

    public function delete($id)
    {
        $this->pastikanBisaDiubah($id);
        if ($this->metode->sudahDipakai($id)) {
            throw new Exception('Metode sudah dipakai transaksi, tidak bisa dihapus');
        }
        $this->metode->delete($id);
        $this->notifyRealTime('delete', $id);
    }

    private function pastikanBisaDiubah($id)
    {
        if ($this->getById($id)['nama_metode'] === 'Tunai') {
            throw new Exception('Metode Tunai tidak boleh diubah atau dihapus');
        }
    }

    private function validasiNama($input, $kecualiId = 0)
    {
        $nama = trim((string) ($input['nama_metode'] ?? ''));
        if ($nama === '' || strlen($nama) > 50) {
            throw new Exception('Nama metode wajib diisi, maksimal 50 karakter');
        }
        if ($this->metode->namaDipakai($nama, $kecualiId)) {
            throw new Exception('Nama metode sudah ada');
        }
        return $nama;
    }

    private function notifyRealTime(string $action, $id): void
    {
        $context = stream_context_create(['http' => [
            'method' => 'POST',
            'header' => "Content-Type: application/json\r\n",
            'content' => json_encode([
                'event' => 'metode.updated',
                'data' => ['action' => $action, 'id' => (int) $id]
            ]),
            'timeout' => 3.0,
            'ignore_errors' => true
        ]]);
        @file_get_contents('http://localhost:3000/notify', false, $context);
    }
}
