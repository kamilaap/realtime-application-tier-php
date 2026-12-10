
<?php

class WebSocketService
{
    private static $url = 'http://localhost:3000/notify';

    public static function send($event, $data)
    {
        $payload = json_encode([
            'event' => $event,
            'data' => $data
        ]);

        $ch = curl_init(self::$url);

        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $payload,
            CURLOPT_HTTPHEADER => [
                'Content-Type: application/json'
            ],
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 3
        ]);

        $response = curl_exec($ch);
        $error = curl_error($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);

        curl_close($ch);

        if ($response === false || $httpCode < 200 || $httpCode >= 300) {
            error_log('WebSocket notification failed: ' . $error);
            return false;
        }

        return true;
    }
}
