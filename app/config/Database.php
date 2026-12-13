<?php

class Database
{
    private $host = '127.0.0.1';
    private $database = 'boogor_db';
    private $username = 'root';
    private $password = '';

    public function getConnection()
    {
        try {
            $db = new PDO(
                "mysql:host={$this->host};dbname={$this->database};charset=utf8mb4",
                $this->username,
                $this->password
            );

            $db->setAttribute(
                PDO::ATTR_ERRMODE,
                PDO::ERRMODE_EXCEPTION
            );

            $db->setAttribute(
                PDO::ATTR_DEFAULT_FETCH_MODE,
                PDO::FETCH_ASSOC
            );

            return $db;

        } catch (PDOException $e) {
            throw new Exception(
                'Koneksi database gagal: ' . $e->getMessage()
            );
        }
    }
}
