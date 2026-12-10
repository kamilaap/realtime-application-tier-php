
# BOOGOR — Sports Venue Booking System

**Tugas Besar Pemrograman Berorientasi Objek (PBO)**

## Identitas Kelompok

| Keterangan | Detail |
|---|---|
| Program Studi | D3 Teknik Informatika |
| Kelas | D3 TI 2C |
| Institusi | Politeknik Negeri Indramayu |

### Anggota Kelompok

1. Rheihanne Alena
2. Kamila Putri Herlambang
3. All Hartawan

---

## Deskripsi Proyek

**BOOGOR** merupakan aplikasi pemesanan lapangan olahraga berbasis desktop yang dikembangkan menggunakan konsep *Object-Oriented Programming* (OOP) dengan pendekatan **3-Tier Architecture Pattern**.

Aplikasi ini dirancang untuk membantu proses pengelolaan data lapangan, jadwal pemesanan, dan transaksi secara terstruktur melalui pemisahan Client-Tier, Application-Tier, dan Data-Tier.

BOOGOR juga dilengkapi dengan teknologi **WebSocket** untuk mendukung komunikasi dan pembaruan informasi secara real-time. Dengan teknologi ini, perubahan data tertentu dapat langsung diterima dan ditampilkan pada aplikasi tanpa perlu melakukan refresh atau meminta data secara manual selama koneksi WebSocket aktif.

## Arsitektur Sistem

BOOGOR menerapkan **3-Tier Architecture Pattern** yang terdiri dari tiga lapisan utama serta satu komponen pendukung komunikasi real-time.

### 1. Client-Tier (Java Swing)

**Repository:** [client-tier-swing](https://github.com/kamilaap/client-tier-swing)

Client-Tier merupakan bagian antarmuka aplikasi yang digunakan oleh admin untuk berinteraksi dengan sistem. Bagian ini dikembangkan menggunakan Java Swing dengan menerapkan MVC Pattern.

**Presentation Layer (MVC Pattern):**

- `model` — Mengelola representasi data.
- `view` — Menampilkan antarmuka aplikasi.
- `controller` — Mengatur interaksi antara view dan model.
- `worker` — Menangani proses di background thread agar antarmuka tetap responsif.
- `api` — Menghubungkan aplikasi dengan Application-Tier melalui REST API.

### 2. Application-Tier (PHP Native)

**Repository:** [application-tier-php](https://github.com/kamilaap/application-tier-php)

Application-Tier berfungsi sebagai penghubung antara Client-Tier dan Data-Tier. Lapisan ini bertanggung jawab menangani permintaan dari client, validasi data, serta proses bisnis aplikasi melalui REST API.

**Business Logic Layer (Service Layer Pattern):**

- `services`
- `core/App`
- `core/Controller`
- `controllers`

**Data Access Layer (DAO Pattern):**

- `core/Model`
- `models`
- `config`

Penerapan Service Layer dan DAO Pattern bertujuan untuk memisahkan logika bisnis dengan proses akses database agar struktur kode lebih terorganisir dan mudah dikembangkan.

### 3. Data-Tier (DBMS MySQL)

**Repository:** [data-tier-mysql](https://github.com/kamilaap/data-tier-mysql)

Data-Tier merupakan lapisan yang bertanggung jawab untuk menyimpan dan mengelola seluruh data aplikasi menggunakan MySQL.

**Data Source Layer:**

- Database Engine
- Database Schema
- Tables
- Relationships

Data yang dikelola meliputi data pengguna, jenis olahraga, lapangan, jadwal pemesanan, maintenance, dan transaksi pembayaran.

### 4. Realtime WebSocket Server (Node.js)

**Repository:** [realtime-websocket-server](https://github.com/kamilaap/realtime-websocket-server)

Realtime WebSocket Server merupakan komponen pendukung yang dikembangkan menggunakan Node.js untuk menangani komunikasi dua arah secara real-time antara server dan client.

Berbeda dengan REST API yang menggunakan pola komunikasi *request-response*, WebSocket memungkinkan koneksi tetap terbuka sehingga server dapat mengirimkan informasi terbaru kepada client secara langsung ketika terjadi perubahan atau aktivitas tertentu.

**Komponen Utama:**

- WebSocket Server
- WebSocket Connection
- Event Handling
- Realtime Notification
- Client Communication

**Penerapan WebSocket pada BOOGOR:**

- **Pemesanan Baru:** Mengirimkan notifikasi ketika terdapat pemesanan lapangan baru.
- **Pembayaran:** Memberikan pembaruan ketika status pembayaran telah diverifikasi.
- **Maintenance:** Mengirimkan informasi ketika terjadi perubahan status maintenance lapangan.
- **Status Pemesanan:** Memberikan pembaruan ketika status pemesanan mengalami perubahan.

Dengan integrasi WebSocket, informasi pada aplikasi BOOGOR dapat diperbarui secara real-time tanpa harus melakukan refresh atau membuka ulang aplikasi selama koneksi WebSocket aktif.

WebSocket Server bukan merupakan tier keempat, melainkan komponen pendukung yang terintegrasi dengan Client-Tier dan Application-Tier untuk melengkapi komunikasi dalam arsitektur 3-Tier.

---

## Alur Komunikasi Sistem

Secara umum, komunikasi antar komponen BOOGOR berlangsung melalui dua mekanisme:

**1. Komunikasi REST API**

Client-Tier mengirimkan permintaan kepada Application-Tier untuk menjalankan proses bisnis. Application-Tier kemudian mengakses database melalui DAO dan mengembalikan hasil pemrosesan kepada client.

**2. Komunikasi WebSocket**

Ketika terjadi aktivitas tertentu, server mengirimkan event melalui WebSocket Server. Client yang terhubung menerima event tersebut dan memperbarui informasi pada antarmuka aplikasi secara real-time.

---

## Teknologi yang Digunakan

| Teknologi | Kegunaan |
|---|---|
| Java Swing | Membangun antarmuka aplikasi desktop |
| PHP Native | Mengelola proses bisnis dan REST API |
| Node.js | Menjalankan WebSocket Server |
| MySQL | Menyimpan dan mengelola database |
| JDBC | Mendukung konektivitas Java dengan database jika diperlukan |
| REST API | Komunikasi request-response antara Client-Tier dan Application-Tier |
| WebSocket | Komunikasi dan pembaruan informasi secara real-time |

## Design Pattern

1. **MVC (Model-View-Controller)** — Memisahkan pengelolaan data, tampilan, dan kontrol pada Client-Tier.
2. **Service Layer Pattern** — Memisahkan logika bisnis dari komponen lainnya.
3. **DAO (Data Access Object) Pattern** — Mengelola proses akses dan manipulasi database.
4. **3-Tier Architecture Pattern** — Memisahkan sistem menjadi Client-Tier, Application-Tier, dan Data-Tier.

## Fitur Utama

- Pengelolaan data lapangan olahraga.
- Pengelolaan jadwal dan ketersediaan lapangan.
- Pemesanan lapangan olahraga.
- Pengelolaan transaksi pembayaran.
- Pengelolaan data pengguna.
- Notifikasi pemesanan baru secara real-time.
- Pembaruan status pembayaran secara real-time.
- Pembaruan status maintenance lapangan secara real-time.
- Pembaruan informasi status pemesanan secara real-time.

---

## Referensi

Pengembangan arsitektur sistem mengacu pada repository berikut:

1. **Client-Tier:** https://github.com/fachrulpbm/client-tier-swing
2. **Application-Tier:** https://github.com/fachrulpbm/application-tier-php
3. **Data-Tier:** https://github.com/fachrulpbm/data-tier-mysql

---

**Mata Kuliah:** Pemrograman Berorientasi Objek (PBO)  
**Program Studi:** D3 Teknik Informatika  
**Politeknik Negeri Indramayu**
