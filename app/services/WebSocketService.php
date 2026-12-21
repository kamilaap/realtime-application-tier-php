<?php
/**
 * Mengirim event ke WebSocket Server (Node.js) lewat HTTP POST.
 * Gagal kirim tidak boleh menggagalkan request utama (hanya dicatat di log).
 */
class WebSocketService
{
    private string $url;
    private string $secret;

    public function __construct()
    {
        $this->url = getenv('WS_EMIT_URL') ?: 'http://127.0.0.1:3000/notify';
        $this->secret = getenv('WS_SECRET') ?: '';
    }

    public function emit(string $event, array $data = []): bool
    {
        $payload = json_encode([
            'event' => $event,
            'data' => $data,
            'timestamp' => date('c'),
        ], JSON_UNESCAPED_UNICODE);

        $header = "Content-Type: application/json\r\n";
        if ($this->secret !== '') {
            $header .= "X-WS-Secret: {$this->secret}\r\n";
        }

        $ctx = stream_context_create(['http' => [
            'method' => 'POST',
            'header' => $header,
            'content' => $payload,
            'timeout' => 1.5,
            'ignore_errors' => true,
        ]]);

        $result = @file_get_contents($this->url, false, $ctx);
        if ($result === false) {
            error_log("[BOOGOR][WS] Gagal mengirim event $event ke {$this->url}");
            return false;
        }

        $status = $this->statusCode($http_response_header ?? []);
        if ($status >= 400) {
            error_log("[BOOGOR][WS] Server membalas HTTP $status untuk event $event");
            return false;
        }
        return true;
    }

    private function statusCode(array $headers): int
    {
        if (isset($headers[0]) && preg_match('#HTTP/\S+\s+(\d{3})#', $headers[0], $m)) {
            return (int) $m[1];
        }
        return 0;
    }
}