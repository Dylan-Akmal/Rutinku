# Rutinku

[![Backend Tests](https://github.com/Dylan-Akmal/Rutinku/actions/workflows/backend-tests.yml/badge.svg)](https://github.com/Dylan-Akmal/Rutinku/actions/workflows/backend-tests.yml)
[![Web Build](https://github.com/Dylan-Akmal/Rutinku/actions/workflows/web-build.yml/badge.svg)](https://github.com/Dylan-Akmal/Rutinku/actions/workflows/web-build.yml)
[![Mobile Checks](https://github.com/Dylan-Akmal/Rutinku/actions/workflows/mobile-checks.yml/badge.svg)](https://github.com/Dylan-Akmal/Rutinku/actions/workflows/mobile-checks.yml)

Rutinku membantu membangun kebiasaan baik lewat pencatatan harian, streak, statistik, pengingat, dan **Lingkaran**, yaitu kelompok kecil teman yang saling melihat progres kebiasaan yang sengaja dibagikan. Satu backend Laravel melayani aplikasi web Vue 3 dan aplikasi Android Flutter.

| Komponen | Teknologi | Folder |
|---|---|---|
| Backend API | Laravel 12, Sanctum, MySQL | [`backend`](backend) |
| Aplikasi web | Vue 3, Vite, Tailwind CSS v4, Pinia, Vue Router | [`web`](web) |
| Aplikasi mobile | Flutter 3.41 (Android), notifikasi lokal | [`mobile`](mobile) |

Dokumen perancangan: [SRS](docs/SRS.md) · [ERD](docs/ERD.md)

## Tampilan

### Web

| Hari Ini | Detail kebiasaan dan heatmap setahun |
|---|---|
| ![Halaman Hari Ini](docs/screenshots/web-hari-ini.png) | ![Detail kebiasaan dengan heatmap](docs/screenshots/web-detail-kebiasaan.png) |
| **Laporan bulanan** | **Lingkaran** |
| ![Laporan bulanan](docs/screenshots/web-laporan.png) | ![Detail lingkaran](docs/screenshots/web-lingkaran.png) |

### Mobile

| Hari Ini | Lingkaran | Pengingat |
|---|---|---|
| <img src="docs/screenshots/mobile-hari-ini.png" alt="Layar Hari Ini di Android" width="260"> | <img src="docs/screenshots/mobile-lingkaran.png" alt="Detail lingkaran di Android" width="260"> | <img src="docs/screenshots/mobile-pengingat.png" alt="Notifikasi pengingat di Android" width="260"> |

## Fitur

- Kebiasaan jenis centang (selesai atau belum) dan hitungan (misalnya 8 gelas air), dengan frekuensi setiap hari, hari tertentu, atau sekian kali per minggu
- Check-in untuk hari ini dan susulan sampai dua hari ke belakang, aman dikirim ulang tanpa tercatat ganda
- Streak harian yang melewati hari tidak terjadwal, streak mingguan untuk frekuensi per minggu, streak terpanjang, dan persentase keberhasilan
- Layar Hari Ini, heatmap setahun per kebiasaan bergaya grafik kontribusi GitHub, dan laporan bulanan dengan grafik harian
- Lingkaran dengan kode undangan: anggota hanya melihat kebiasaan yang dibagikan, tanpa catatan pribadi atau jam pengingat
- Pengingat lokal di Android sesuai jam setiap kebiasaan, tetap muncul walaupun aplikasi ditutup
- Email rekap mingguan otomatis setiap Senin pukul 07.00 WIB
- Seluruh tanggal mengikuti zona waktu Asia/Jakarta dan pesan kesalahan berbahasa Indonesia

## Arsitektur

```
 Vue 3 (web)  ─┐
               ├──  REST API Laravel 12 + Sanctum  ──  MySQL
 Flutter (HP) ─┘         │
                         └── StreakCalculator: satu sumber aturan streak, heatmap, dan laporan
```

Status setiap hari (selesai, sebagian, terlewat, tidak terjadwal) dihitung di backend oleh `StreakCalculator`. Web dan mobile hanya menampilkannya, sehingga aturan streak cukup ditulis dan diuji di satu tempat. Pengingat dijadwalkan di perangkat Android dari data jam pengingat milik backend, sedangkan rekap mingguan dikirim oleh scheduler Laravel.

## Menjalankan backend

Kebutuhan: PHP 8.2+, Composer, dan MySQL 8 (misalnya lewat XAMPP).

```bash
cd backend
composer install
cp .env.example .env
php artisan key:generate
```

Buat database `rutinku` (dan `rutinku_test` untuk tes) dengan collation `utf8mb4_unicode_ci`, lalu:

```bash
php artisan migrate
php artisan db:seed --class=DemoDataSeeder
php artisan serve
```

API berjalan di `http://127.0.0.1:8000/api`. Cek dengan membuka `http://127.0.0.1:8000/api/health`.

Rekap mingguan dijalankan oleh scheduler Laravel (`php artisan schedule:work` saat pengembangan). Untuk mencoba satu minggu tertentu tanpa menandai rekap sebagai terkirim:

```bash
php artisan recaps:weekly --week=2026-12-07
```

Dengan `MAIL_MAILER=log`, isi email ditulis ke `storage/logs/laravel.log`.

### Akun demo

Semua akun memakai kata sandi `rahasia123`.

| Email | Isi |
|---|---|
| `leeah@rutinku.test` | 5 kebiasaan aktif dengan riwayat sampai 75 hari, 1 kebiasaan diarsipkan, pemilik lingkaran Teman Kos |
| `dylan@rutinku.test` | 2 kebiasaan, anggota Teman Kos |
| `bima@rutinku.test` | 1 kebiasaan, anggota Teman Kos |

## Menjalankan web

Kebutuhan: Node.js 20.19+ (disarankan 22).

```bash
cd web
npm install
cp .env.example .env
npm run dev
```

Buka `http://localhost:5173`, lalu klik **Isi akun demo** di halaman Masuk. Panduan lengkap ada di [web/README.md](web/README.md).

## Menjalankan mobile

Kebutuhan: Flutter 3.41.9 dan emulator atau HP Android.

```bash
cd mobile
flutter pub get
flutter run
```

Dari emulator, backend di laptop diakses lewat `http://10.0.2.2:8000/api`. Untuk HP fisik, alamatnya bisa diganti dengan `--dart-define=API_BASE_URL=...`. Panduan lengkap, termasuk pengaturan pengingat, ada di [mobile/README.md](mobile/README.md).

## Tes dan CI

| Bagian | Perintah | Cakupan |
|---|---|---|
| Backend | `php artisan test` | 158 tes fitur dan unit dengan database `rutinku_test`. Logika streak diuji dengan waktu yang dibekukan (`Carbon::setTestNow`), termasuk pergantian hari tepat setelah tengah malam WIB |
| Web | `npm run build` | Build produksi Vite |
| Mobile | `flutter analyze` dan `flutter test` | 16 tes untuk layar masuk, pembacaan data API, jadwal pengingat, dan util format |

Ketiganya berjalan otomatis di GitHub Actions setiap ada perubahan di folder masing-masing.

## Endpoint API

Semua endpoint berawalan `/api`, menerima dan mengembalikan JSON. Endpoint bertanda 🔒 memerlukan header `Authorization: Bearer <token>`.

| Metode | Endpoint | Keterangan |
|---|---|---|
| GET | `/health` | Cek kesehatan layanan |
| POST | `/auth/register` | Daftar akun |
| POST | `/auth/login` | Masuk (dibatasi 10 percobaan per menit) |
| POST | `/auth/logout` 🔒 | Keluar dan cabut token yang dipakai |
| GET | `/me` 🔒 | Lihat profil |
| PUT | `/me` 🔒 | Ubah nama, email, atau pilihan rekap mingguan |
| PUT | `/me/password` 🔒 | Ubah kata sandi dan keluarkan sesi di perangkat lain |
| GET | `/today` 🔒 | Kebiasaan terjadwal hari ini beserta progres dan ringkasan |
| GET | `/habits?status=active\|archived` 🔒 | Daftar kebiasaan |
| POST | `/habits` 🔒 | Tambah kebiasaan (maksimal 20 aktif) |
| GET | `/habits/{id}` 🔒 | Detail kebiasaan beserta streak dan statistik |
| PUT | `/habits/{id}` 🔒 | Ubah kebiasaan |
| DELETE | `/habits/{id}` 🔒 | Hapus kebiasaan beserta riwayatnya |
| POST | `/habits/{id}/archive` 🔒 | Arsipkan kebiasaan |
| POST | `/habits/{id}/restore` 🔒 | Pulihkan kebiasaan |
| PUT | `/habits/{id}/check-ins/{tanggal}` 🔒 | Catat atau perbarui check-in (hari ini sampai 2 hari lalu) |
| DELETE | `/habits/{id}/check-ins/{tanggal}` 🔒 | Batalkan check-in |
| GET | `/habits/{id}/heatmap?year=` 🔒 | Status setiap tanggal dalam satu tahun |
| GET | `/reports/monthly?month=TTTT-BB` 🔒 | Laporan bulanan semua kebiasaan |
| GET | `/circles` 🔒 | Lingkaran yang diikuti |
| POST | `/circles` 🔒 | Buat lingkaran |
| POST | `/circles/join` 🔒 | Gabung dengan kode undangan (dibatasi 10 percobaan per menit) |
| GET | `/circles/{id}` 🔒 | Anggota dan progres kebiasaan yang dibagikan |
| PUT | `/circles/{id}` 🔒 | Ganti nama (pemilik) |
| DELETE | `/circles/{id}` 🔒 | Hapus lingkaran (pemilik) |
| POST | `/circles/{id}/invite-code` 🔒 | Buat ulang kode undangan (pemilik) |
| POST | `/circles/{id}/leave` 🔒 | Keluar dari lingkaran |
| DELETE | `/circles/{id}/members/{userId}` 🔒 | Keluarkan anggota (pemilik) |
| POST | `/circles/{id}/habits` 🔒 | Bagikan kebiasaan sendiri |
| DELETE | `/circles/{id}/habits/{habitId}` 🔒 | Berhenti membagikan kebiasaan |

## Lisensi

[MIT](LICENSE)