# Smart Flood Warning Berbasis IoT

Prototype sistem pemantauan ketinggian air dan kondisi hujan menggunakan ESP32, sensor, dashboard web, serta integrasi AI melalui n8n dan notifikasi Telegram.

> **Status repository:** kode sumber sudah dibersihkan dari kredensial Wi-Fi dan data log lokal. Namun, sistem belum boleh dianggap siap produksi atau diekspos ke internet sebelum konfigurasi, kalibrasi, dan pengamanan endpoint diselesaikan.

## Fitur

- Pembacaan jarak permukaan air menggunakan sensor ultrasonik.
- Pembacaan sensor ketinggian air dan sensor hujan melalui input analog ESP32.
- Indikator status melalui LED dan buzzer.
- Pengiriman data sensor ke backend PHP.
- Dashboard web untuk menampilkan data terbaru, grafik, dan riwayat status.
- Endpoint data monitoring untuk dibaca AI Agent melalui n8n.
- Chat AI pada dashboard dan notifikasi Telegram berdasarkan perubahan status.

## Struktur folder

```text
banjir/
├── index.php
├── api_data.php
├── ai_data.php
├── chat_proxy.php
├── insert.php
├── iot_flood/
│   └── iot_flood.ino
└── n8n_website_ai_telegram_alerts.json
```

## Teknologi

- ESP32 dan Arduino IDE
- PHP dan MySQL
- HTML, JavaScript, Tailwind CSS CDN
- Chart.js dan chartjs-plugin-zoom
- n8n
- Google Gemini melalui kredensial n8n
- Telegram Bot melalui kredensial n8n

## Persyaratan

- Web server lokal (misalnya Laragon/XAMPP) dengan PHP dan ekstensi `mysqli`, `curl`, serta `mbstring`.
- MySQL/MariaDB.
- Arduino IDE dan board package ESP32.
- n8n yang dapat diakses oleh PHP dan ESP32.
- Akun/API Google Gemini dan bot Telegram jika fitur AI dan notifikasi digunakan.

## Instalasi backend

1. Salin folder proyek ke document root web server, misalnya `C:\laragon\www\banjir`.
2. Buat database MySQL bernama `iot_banjir`.
3. Siapkan tabel `sensor_data`, `rain_events`, dan `event_history` sesuai kolom yang digunakan pada query di file PHP.
4. Sesuaikan konfigurasi koneksi database pada `ai_data.php`, `api_data.php`, dan `insert.php` dengan lingkungan lokal.
5. Pastikan ekstensi PHP `mysqli`, `curl`, dan `mbstring` aktif.
6. Jalankan web server dan MySQL, lalu buka `http://localhost/banjir/`.

**Catatan database:** arsip sumber yang diterima tidak menyertakan file SQL/schema. Karena itu, struktur tabel belum dapat dipastikan hanya dari repository ini. Kolom yang dipakai kode antara lain:
- `sensor_data`: `id`, `distance_cm`, `water_level`, `rain_intensity`, `created_at`.
- `rain_events`: `id`, `started_at`, `ended_at`, `duration_seconds`.
- `event_history`: `id`, `event_type`, `description`, `duration_minutes`, `rise_speed_cm_per_min`, `created_at`.

Pastikan tipe data, primary key, auto increment, dan default `created_at` sesuai dengan query sebelum menjalankan aplikasi.

## Konfigurasi ESP32

Buka `iot_flood/iot_flood.ino`, lalu ubah nilai berikut sesuai jaringan dan server lokal:

```cpp
const char* ssid = "NAMA_WIFI";
const char* password = "PASSWORD_WIFI";
const char* serverName = "http://ALAMAT_IP_SERVER/banjir/insert.php";
```

Ganti `ALAMAT_IP_SERVER` dengan alamat IPv4 komputer yang menjalankan web server. ESP32 dan server harus dapat saling terhubung melalui jaringan yang sama. Pastikan URL menggunakan `http://` atau `https://` dengan format yang benar.

Jangan commit nama Wi-Fi, password, token, atau kredensial pribadi ke repository publik.

## Konfigurasi n8n, AI, dan Telegram

1. Import `n8n_website_ai_telegram_alerts.json` ke n8n.
2. Hubungkan kembali kredensial Google Gemini dan Telegram melalui pengaturan Credentials di n8n.
3. Ganti `YOUR_TELEGRAM_CHAT_ID` pada node Telegram dengan Chat ID tujuan.
4. Pastikan URL endpoint `ai_data.php` pada node HTTP Request Tool sesuai dengan alamat server yang dapat dijangkau dari lingkungan n8n.
5. Aktifkan workflow setelah seluruh node dan kredensial diuji.
6. Sesuaikan URL webhook `flood-chat` dan `flood-alert` jika path atau konfigurasi n8n berbeda.

`host.docker.internal` hanya sesuai untuk lingkungan tertentu, misalnya n8n di Docker pada host yang mendukung alamat tersebut. Uji konektivitas dari dalam lingkungan n8n.

## Hal penting sebelum digunakan

### 1. Samakan kalibrasi dan ambang status

Terdapat perbedaan nilai pada kode yang diterima:
- Program ESP32 memakai jarak sensor-ke-dasar `10.5 cm`, dengan batas AMAN `3 cm` dan WASPADA `5 cm`.
- `insert.php` menghitung tinggi air dari `12 cm`, dengan batas AMAN `2 cm` dan WASPADA `5 cm`.
- `api_data.php` dan `ai_data.php` menghitung dari `10.5 cm`, dengan batas AMAN `3 cm` dan WASPADA `5 cm`.
- Instruksi AI pada workflow menyebut tinggi wadah `12 cm` dan ambang AMAN `0–2 cm`, WASPADA `>2–5 cm`, BAHAYA `>5 cm`.
- Metadata ambang pada respons `ai_data.php` juga menyebut nilai `12 cm` dan `0–2 cm`.

Nilai-nilai tersebut **belum konsisten**. Ukur jarak sensor ke dasar wadah yang sebenarnya, tentukan satu nilai kalibrasi dan ambang status yang benar, lalu samakan pada ESP32, seluruh endpoint PHP, dan instruksi AI. Jangan menganggap angka dalam README ini sebagai hasil kalibrasi perangkat.

### 2. Amankan endpoint

- `insert.php` menerima POST sensor tanpa autentikasi. Jangan mengekspos endpoint ini langsung ke internet; tambahkan autentikasi atau mekanisme verifikasi perangkat.
- `ai_data.php` mengembalikan data monitoring tanpa autentikasi. Batasi aksesnya agar hanya layanan internal/n8n yang dapat menggunakannya.
- `chat_proxy.php` meneruskan pesan ke n8n. Pertimbangkan rate limiting, validasi input, dan pembatasan akses.
- Gunakan HTTPS dan kredensial database dengan hak akses minimum untuk deployment non-lokal.
- Jangan memasukkan file log, dump database, token, password, atau file konfigurasi lokal ke Git.

### 3. Batasan prototype

Ambang status merupakan ambang untuk wadah prototype, bukan standar resmi banjir lapangan. Sistem ini bukan pengganti informasi, peringatan, atau instruksi evakuasi dari otoritas berwenang.

## Pengujian sebelum demo/deployment

- [ ] ESP32 berhasil tersambung ke Wi-Fi.
- [ ] ESP32 berhasil mengirim data ke `insert.php`.
- [ ] Data tersimpan dan timestamp sesuai zona waktu yang digunakan.
- [ ] Dashboard menampilkan data terbaru, grafik, dan riwayat.
- [ ] Nilai kalibrasi dan ambang status sudah sama di semua komponen.
- [ ] AI membaca data aktual melalui endpoint monitoring.
- [ ] Chat dashboard berhasil berkomunikasi dengan n8n.
- [ ] Notifikasi Telegram berhasil diterima untuk kondisi yang sesuai.
- [ ] Endpoint internal tidak terbuka bebas ke internet.
- [ ] Tidak ada kredensial atau data log pribadi di commit.

## Lisensi

Belum ada file lisensi pada repository ini. Tambahkan lisensi jika proyek akan dibagikan atau digunakan ulang oleh pihak lain.
