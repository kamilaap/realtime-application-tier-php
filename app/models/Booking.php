<?php
require_once __DIR__ . '/../config/Constants.php';
require_once __DIR__ . '/../exceptions/AppException.php';

class Booking
{
    public const JAM_BUKA = 8 * 3600;
    public const JAM_TUTUP = 22 * 3600;
    public const DURASI_MAKS = 8;

    private ?int $id = null;
    private string $kodeBooking;
    private int $idPelanggan;
    private int $idLapangan;
    private int $idAdmin;
    private int $idStatus = BookingStatus::MENUNGGU;
    private string $tanggalMain;
    private string $jamMulai;
    private string $jamSelesai;
    private int $durasi;
    private float $hargaPerJam;
    private float $totalHarga;
    private ?string $catatan;

    public function __construct(
        int $idPelanggan,
        int $idLapangan,
        int $idAdmin,
        string $tanggalMain,
        string $jamMulai,
        $durasi,
        float $hargaPerJam,
        ?string $catatan = null
    ) {
        if ($hargaPerJam <= 0) {
            throw new ValidationException('Harga lapangan tidak valid');
        }
        $j = self::hitungJadwal($tanggalMain, $jamMulai, $durasi);

        $this->kodeBooking = 'BGR-' . date('YmdHis') . '-' . random_int(1000, 9999);
        $this->idPelanggan = $idPelanggan;
        $this->idLapangan = $idLapangan;
        $this->idAdmin = $idAdmin;
        $this->tanggalMain = $j['tanggal'];
        $this->jamMulai = $j['mulai'];
        $this->jamSelesai = $j['selesai'];
        $this->durasi = $j['durasi'];
        $this->hargaPerJam = $hargaPerJam;
        $this->totalHarga = $hargaPerJam * $j['durasi'];
        $this->catatan = self::nullIfEmpty($catatan);
    }

    public static function hitungJadwal(string $tanggal, string $jamMulai, $durasi): array
    {
        $d = DateTime::createFromFormat('Y-m-d', $tanggal);
        if (!$d || $d->format('Y-m-d') !== $tanggal) {
            throw new ValidationException('Format tanggal harus YYYY-MM-DD');
        }
        if (!preg_match('/^([01]\d|2[0-3]):([0-5]\d)(?::([0-5]\d))?$/', $jamMulai, $m)) {
            throw new ValidationException('Format jam harus HH:MM atau HH:MM:SS');
        }
        $durasi = filter_var($durasi, FILTER_VALIDATE_INT);
        if ($durasi === false || $durasi < 1) {
            throw new ValidationException('Durasi minimal 1 jam');
        }
        if ($durasi > self::DURASI_MAKS) {
            throw new ValidationException('Durasi maksimal ' . self::DURASI_MAKS . ' jam');
        }
        $mulai = (int) $m[1] * 3600 + (int) $m[2] * 60 + (int) ($m[3] ?? 0);
        $selesai = $mulai + $durasi * 3600;
        if ($mulai < self::JAM_BUKA || $selesai > self::JAM_TUTUP) {
            throw new ValidationException('Jam operasional adalah 08:00 sampai 22:00');
        }
        return [
            'tanggal' => $tanggal,
            'durasi' => $durasi,
            'mulai' => gmdate('H:i:s', $mulai),
            'selesai' => gmdate('H:i:s', $selesai),
            'mulaiDetik' => $mulai,
        ];
    }

    public function getId(): ?int
    {
        return $this->id;
    }
    public function getKodeBooking(): string
    {
        return $this->kodeBooking;
    }
    public function getIdPelanggan(): int
    {
        return $this->idPelanggan;
    }
    public function getIdLapangan(): int
    {
        return $this->idLapangan;
    }
    public function getIdAdmin(): int
    {
        return $this->idAdmin;
    }
    public function getIdStatus(): int
    {
        return $this->idStatus;
    }
    public function getTanggalMain(): string
    {
        return $this->tanggalMain;
    }
    public function getJamMulai(): string
    {
        return $this->jamMulai;
    }
    public function getJamSelesai(): string
    {
        return $this->jamSelesai;
    }
    public function getDurasi(): int
    {
        return $this->durasi;
    }
    public function getHargaPerJam(): float
    {
        return $this->hargaPerJam;
    }
    public function getTotalHarga(): float
    {
        return $this->totalHarga;
    }
    public function getCatatan(): ?string
    {
        return $this->catatan;
    }

    public function toArray(): array
    {
        return ['id' => $this->id] + $this->toDbArray();
    }

    public function toDbArray(): array
    {
        return [
            'kode_booking' => $this->kodeBooking,
            'id_pelanggan' => $this->idPelanggan,
            'id_lapangan' => $this->idLapangan,
            'id_admin' => $this->idAdmin,
            'id_status' => $this->idStatus,
            'tanggal_main' => $this->tanggalMain,
            'jam_mulai' => $this->jamMulai,
            'jam_selesai' => $this->jamSelesai,
            'durasi' => $this->durasi,
            'harga_per_jam' => $this->hargaPerJam,
            'total_harga' => $this->totalHarga,
            'catatan' => $this->catatan,
        ];
    }

    private static function nullIfEmpty($v): ?string
    {
        $v = trim((string) $v);
        return $v === '' ? null : $v;
    }
}
