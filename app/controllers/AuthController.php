<?php

require_once __DIR__ . '/../services/AuthService.php';

class AuthController
{
    private $authService;

    public function __construct($db)
    {
        $this->authService = new \AuthService($db);
    }

    private function response($status, $message, $data = null)
    {
        http_response_code($status);
        echo json_encode([
            'success' => $status >= 200 && $status < 300,
            'message' => $message,
            'data' => $data
        ]);
    }

    public function login()
    {
        try {
            $input = json_decode(file_get_contents('php://input'), true);

            if (!is_array($input)) {
                throw new Exception('Format JSON tidak valid');
            }

            $user = $this->authService->login(
                $input['email'] ?? '',
                $input['password'] ?? ''
            );

            $this->response(200, 'Login berhasil', $user);
        } catch (Exception $e) {
            $status = $e->getMessage() === 'Email atau password salah' ? 401 : 400;
            $this->response($status, $e->getMessage());
        }
    }

    public function logout()
    {
        $this->response(200, 'Logout berhasil');
    }
}
