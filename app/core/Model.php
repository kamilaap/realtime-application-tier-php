<?php
abstract class Model
{
    protected PDO $conn;

    public function __construct(PDO $db)
    {
        $this->conn = $db;
    }

    abstract protected function table(): string;

    public function findById(int $id): ?array
    {
        $row = $this->run("SELECT * FROM `{$this->table()}` WHERE id = :id", ['id' => $id])
            ->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    public function deleteById(int $id): bool
    {
        return $this->run("DELETE FROM `{$this->table()}` WHERE id = :id", ['id' => $id])->rowCount() > 0;
    }

    public function transaction(callable $fn)
    {
        $this->conn->beginTransaction();
        try {
            $result = $fn();
            $this->conn->commit();
            return $result;
        } catch (Throwable $e) {
            if ($this->conn->inTransaction()) {
                $this->conn->rollBack();
            }
            throw $e;
        }
    }

    protected function run(string $sql, array $params = []): PDOStatement
    {
        $stmt = $this->conn->prepare($sql);
        foreach ($params as $key => $value) {
            $type = is_int($value) ? PDO::PARAM_INT : (is_null($value) ? PDO::PARAM_NULL : PDO::PARAM_STR);
            $stmt->bindValue(is_int($key) ? $key + 1 : ':' . ltrim($key, ':'), $value, $type);
        }
        $stmt->execute();
        return $stmt;
    }

    protected function exists(string $table, int $id): bool
    {
        static $allowed = ['user', 'pelanggan', 'lapangan', 'metode_pembayaran', 'booking'];
        if (!in_array($table, $allowed, true)) {
            throw new InvalidArgumentException('Tabel tidak diizinkan');
        }
        return (bool) $this->run("SELECT 1 FROM `$table` WHERE id = :id LIMIT 1", ['id' => $id])->fetchColumn();
    }

    /** Menambah 1 baris untuk mendeteksi has_more tanpa COUNT(*) pada tabel besar. */
    
protected function paginate(
    string $sql,
    array $params,
    int $limit,
    int $offset
): array {

    // Batasi nilai agar tidak ada input negatif atau terlalu besar.
    $limit = max(1, min(200, $limit));
    $offset = max(0, $offset);

    // LIMIT dan OFFSET dimasukkan sebagai integer yang sudah divalidasi.
    $sql .= " LIMIT " . ($limit + 1)
          . " OFFSET " . $offset;

    $rows = $this->run($sql, $params)
        ->fetchAll(PDO::FETCH_ASSOC);

    $hasMore = count($rows) > $limit;

    if ($hasMore) {
        array_pop($rows);
    }

    return [
        'items' => $rows,
        'has_more' => $hasMore
    ];
}

}
