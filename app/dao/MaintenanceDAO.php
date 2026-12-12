<?php

class MaintenanceDAO
{
    private $conn;

    public function __construct($db)
    {
        $this->conn = $db;
    }

    public function getAll()
    {
        $sql = "SELECT m.*, l.nama_lapangan,
                       pm.nama_prioritas, u.nama AS nama_admin
                FROM maintenance m
                JOIN lapangan l ON m.id_lapangan = l.id
                JOIN prioritas_maintenance pm ON m.id_prioritas = pm.id
                LEFT JOIN user u ON m.id_admin = u.id
                ORDER BY m.tanggal_maintenance DESC, m.id DESC";

        $stmt = $this->conn->prepare($sql);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getById($id)
    {
        $sql = "SELECT m.*, l.nama_lapangan,
                       pm.nama_prioritas, u.nama AS nama_admin
                FROM maintenance m
                JOIN lapangan l ON m.id_lapangan = l.id
                JOIN prioritas_maintenance pm ON m.id_prioritas = pm.id
                LEFT JOIN user u ON m.id_admin = u.id
                WHERE m.id = :id";

        $stmt = $this->conn->prepare($sql);
        $stmt->execute(['id' => $id]);

        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function getPrioritasAll()
    {
        $stmt = $this->conn->prepare(
            'SELECT id, nama_prioritas FROM prioritas_maintenance ORDER BY id'
        );
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function lapanganExists($id)
    {
        $stmt = $this->conn->prepare('SELECT COUNT(*) AS total FROM lapangan WHERE id = :id');
        $stmt->execute(['id' => $id]);

        return (int) $stmt->fetch(PDO::FETCH_ASSOC)['total'] > 0;
    }

    public function prioritasExists($id)
    {
        $stmt = $this->conn->prepare(
            'SELECT COUNT(*) AS total FROM prioritas_maintenance WHERE id = :id'
        );
        $stmt->execute(['id' => $id]);

        return (int) $stmt->fetch(PDO::FETCH_ASSOC)['total'] > 0;
    }

    public function adminExists($id)
    {
        $stmt = $this->conn->prepare('SELECT COUNT(*) AS total FROM user WHERE id = :id');
        $stmt->execute(['id' => $id]);

        return (int) $stmt->fetch(PDO::FETCH_ASSOC)['total'] > 0;
    }

    public function create($data)
    {
        $sql = "INSERT INTO maintenance
                    (id_lapangan, id_prioritas, id_admin, tanggal_maintenance,
                     deskripsi, biaya, status)
                VALUES
                    (:id_lapangan, :id_prioritas, :id_admin, :tanggal_maintenance,
                     :deskripsi, :biaya, :status)";

        $stmt = $this->conn->prepare($sql);
        $stmt->execute($data);

        return $this->conn->lastInsertId();
    }

    public function update($id, $data)
    {
        $sql = "UPDATE maintenance SET
                    id_lapangan = :id_lapangan,
                    id_prioritas = :id_prioritas,
                    id_admin = :id_admin,
                    tanggal_maintenance = :tanggal_maintenance,
                    deskripsi = :deskripsi,
                    biaya = :biaya,
                    status = :status
                WHERE id = :id";

        $stmt = $this->conn->prepare($sql);

        return $stmt->execute(array_merge($data, ['id' => $id]));
    }

    public function updateStatus($id, $status)
    {
        $stmt = $this->conn->prepare(
            'UPDATE maintenance SET status = :status WHERE id = :id'
        );

        return $stmt->execute(['status' => $status, 'id' => $id]);
    }

    public function delete($id)
    {
        $stmt = $this->conn->prepare('DELETE FROM maintenance WHERE id = :id');

        return $stmt->execute(['id' => $id]);
    }
}
