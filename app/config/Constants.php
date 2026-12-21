<?php
final class BookingStatus
{
    const MENUNGGU = 1;
    const DIKONFIRMASI = 2;
    const SELESAI = 3;
    const DIBATALKAN = 4;
    const TRANSISI = [1 => [2, 4], 2 => [3, 4], 3 => [], 4 => []];
}

final class PaymentStatus
{
    const BELUM_BAYAR = 1;
    const MENUNGGU_VERIFIKASI = 2;
    const LUNAS = 3;
    const DITOLAK = 4;
}

final class PaymentRule
{
    const DP_MIN_PERCENT = 30;
}
