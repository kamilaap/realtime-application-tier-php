<?php

class WebSocketService
{
    private string $notifyUrl;

    public function __construct(
        string $notifyUrl = 'http://localhost:3000/notify'
    ) {
        $this->notifyUrl = $notifyUrl;
    }

    // Mengirim event ke server WebSocket
    public function send(string $event, array $data = []): array
    {
        if (!function_exists('curl_init')) {
            return [
                'success' => false,
                'message' => 'Ekstensi PHP cURL belum aktif'
            ];
        }

        $payload = [
            'event' => $event,
            'data' => $data
        ];

        $jsonPayload = json_encode(
            $payload,
            JSON_UNESCAPED_UNICODE
        );

        if ($jsonPayload === false) {
            return [
                'success' => false,
                'message' => 'Gagal membuat JSON: ' . json_last_error_msg()
            ];
        }

        $ch = curl_init($this->notifyUrl);

        if ($ch === false) {
            return [
                'success' => false,
                'message' => 'Gagal menginisialisasi koneksi cURL'
            ];
        }

        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $jsonPayload,
            CURLOPT_HTTPHEADER => [
                'Content-Type: application/json',
                'Accept: application/json'
            ],
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 3,
            CURLOPT_TIMEOUT => 5
        ]);

        $response = curl_exec($ch);
        $error = curl_error($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);

        curl_close($ch);

        if ($response === false) {
            return [
                'success' => false,
                'message' => 'Gagal menghubungi server WebSocket: ' . $error
            ];
        }

        if ($httpCode < 200 || $httpCode >= 300) {
            return [
                'success' => false,
                'message' => 'Server WebSocket mengembalikan HTTP ' . $httpCode,
                'response' => $response
            ];
        }

        return [
            'success' => true,
            'message' => 'Notifikasi berhasil diteruskan ke server WebSocket',
            'http_code' => $httpCode,
            'response' => json_decode($response, true)
        ];
    }

    // Notifikasi booking
    public function notifyBookingCreated($data)
    {
        return $this->send('booking.created', $data ?? []);
    }

    public function notifyBookingUpdated($data)
    {
        return $this->send('booking.updated', $data ?? []);
    }

    public function notifyBookingStatusUpdated($data)
    {
        return $this->send('booking.status_updated', $data ?? []);
    }

    public function notifyBookingCancelled($data)
    {
        return $this->send('booking.cancelled', $data ?? []);
    }

    // Notifikasi pembayaran
    public function notifyPaymentCreated($data)
    {
        return $this->send('payment.created', $data ?? []);
    }

    public function notifyPaymentVerified($data)
    {
        return $this->send('payment.verified', $data ?? []);
    }

    public function notifyPaymentRejected($data)
    {
        return $this->send('payment.rejected', $data ?? []);
    }
}
