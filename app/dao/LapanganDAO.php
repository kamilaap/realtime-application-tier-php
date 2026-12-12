<?php

class LapanganDAO
{
    private $conn;

    public function __construct($db)
    {
        $this->conn = $db;
    }

    public function getAll()
    {
        $sql = "SELECT l.*, jo.nama_olahraga
                FROM lapangan l
                LEFT JOIN jenis_olahraga jo ON l.id_jenis = jo.id
                ORDER BY l.id DESC";

        $stmt = $this->conn->prepare($sql);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getById($id)
    {
        $sql = "SELECT l.*, jo.nama_olahraga
                FROM lapangan l
                LEFT JOIN jenis_olahraga jo ON l.id_jenis = jo.id
                WHERE l.id = :id";

        $stmt = $this->conn->prepare($sql);
        $stmt->execute(['id' => $id]);

        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function getJenisOlahragaAll()
    {
        $stmt = $this->conn->prepare(
            'SELECT id, nama_olahraga FROM jenis_olahraga ORDER BY nama_olahraga'
        );
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function jenisOlahragaExists($id)
    {
        $stmt = $this->conn->prepare(
            'SELECT COUNT(*) AS total FROM jenis_olahraga WHERE id = :id'
        );
        $stmt->execute(['id' => $id]);

        return (int) $stmt->fetch(PDO::FETCH_ASSOC)['total'] > 0;
    }

    public function create($data)
    {
        $sql = "INSERT INTO lapangan
                    (id_jenis, nama_lapangan, harga_per_jam, lokasi, deskripsi, status)
                VALUES
                    (:id_jenis, :nama_lapangan, :harga_per_jam, :lokasi, :deskripsi, :status)";

        $stmt = $this->conn->prepare($sql);
        $stmt->execute($data);

        return $this->conn->lastInsertId();
    }

    public function update($id, $data)
    {
        $sql = "UPDATE lapangan SET
                    id_jenis = :id_jenis,
                    nama_lapangan = :nama_lapangan,
                    harga_per_jam = :harga_per_jam,
                    lokasi = :lokasi,
                    deskripsi = :deskripsi,
                    status = :status
                WHERE id = :id";

        $stmt = $this->conn->prepare($sql);

        return $stmt->execute(array_merge($data, ['id' => $id]));
    }

    public function delete($id)
    {
        $stmt = $this->conn->prepare('DELETE FROM lapangan WHERE id = :id');

        return $stmt->execute(['id' => $id]);
    }
}
