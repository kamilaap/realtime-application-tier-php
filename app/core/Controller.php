<?php
require_once __DIR__ . '/../exceptions/AppException.php';

abstract class Controller
{
    protected ?array $meta = null;

    protected function json(int $status, string $message, $data = null): void
    {
        http_response_code($status);
        $out = ['success' => $status >= 200 && $status < 300, 'message' => $message, 'data' => $data];
        if ($this->meta !== null) {
            $out['meta'] = $this->meta;
        }
        echo json_encode($out, JSON_UNESCAPED_UNICODE);
    }

    protected function input(): array
    {
        $data = json_decode(file_get_contents('php://input'), true);
        if (!is_array($data)) {
            throw new \ValidationException('Format JSON tidak valid');
        }
        return $data;
    }

    protected function paging(): array
    {
        $limit = max(1, min(200, (int) ($_GET['limit'] ?? 50)));
        $offset = max(0, (int) ($_GET['offset'] ?? 0));
        return [$limit, $offset];
    }

    protected function filters(array $keys): array
    {
        $out = [];
        foreach ($keys as $k) {
            if (isset($_GET[$k]) && $_GET[$k] !== '') {
                $out[$k] = trim((string) $_GET[$k]);
            }
        }
        return $out;
    }

    protected function handle(callable $fn, int $okStatus = 200, string $okMessage = 'OK'): void
    {
        try {
            $this->json($okStatus, $okMessage, $fn());
        } catch (\AppException $e) {
            $this->json($e->getHttpCode(), $e->getMessage());
       } catch (PDOException $e) {

    error_log('[BOOGOR][DB] Message: ' . $e->getMessage());
    error_log('[BOOGOR][DB] SQLSTATE: ' . $e->getCode());

    if (isset($e->errorInfo)) {
        error_log(
            '[BOOGOR][DB] Error Info: '
            . json_encode($e->errorInfo)
        );
    }

    $this->json(
        500,
        'Terjadi kesalahan pada database'
    );
} catch (Throwable $e) {
            error_log('[BOOGOR] ' . $e->getMessage());
            $this->json(500, 'Terjadi kesalahan pada server');
        }
    }
}
