
<?php

require_once __DIR__ . '/../dao/UserDAO.php';

class AuthService
{
    private $userDAO;

    public function __construct($db)
    {
        $this->userDAO = new \UserDAO($db);
    }

    public function login($email, $password)
    {
        $email = trim((string) $email);
        $password = (string) $password;

        if ($email === '' || $password === '') {
            throw new Exception('Email dan password wajib diisi');
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new Exception('Format email tidak valid');
        }

        $user = $this->userDAO->findByEmail($email);

        if (!$user) {
            throw new Exception('Email atau password salah');
        }

        $storedHash = $user['password'];

        // Mendukung password_hash() dan hash SHA-256 lama.
        $isValidPassword = password_verify($password, $storedHash);

        if (
            !$isValidPassword
            && preg_match('/^[a-f0-9]{64}$/i', $storedHash)
        ) {
            $isValidPassword = hash_equals(
                strtolower($storedHash),
                hash('sha256', $password)
            );
        }

        if (!$isValidPassword) {
            throw new Exception('Email atau password salah');
        }

        return [
            'id' => (int) $user['id'],
            'id_role' => (int) $user['id_role'],
            'nama' => $user['nama'],
            'email' => $user['email'],
            'no_hp' => $user['no_hp'],
            'nama_role' => $user['nama_role']
        ];
    }
}