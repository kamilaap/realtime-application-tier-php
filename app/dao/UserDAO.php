<?php

class UserDAO
{
    private $conn;

    public function __construct($db)
    {
        $this->conn = $db;
    }

    public function findByEmail($email)
    {
        $sql = "SELECT u.id, u.id_role, u.nama, u.email, u.no_hp,
                       u.password, r.nama_role
                FROM user u
                JOIN role r ON u.id_role = r.id
                WHERE u.email = :email
                LIMIT 1";

        $stmt = $this->conn->prepare($sql);
        $stmt->execute(['email' => $email]);

        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
}
