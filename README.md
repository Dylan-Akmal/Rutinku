# Rutinku

[![Backend Tests](https://github.com/Dylan-Akmal/Rutinku/actions/workflows/backend-tests.yml/badge.svg)](https://github.com/Dylan-Akmal/Rutinku/actions/workflows/backend-tests.yml)

Rutinku membantu membangun kebiasaan baik lewat pencatatan harian, streak, statistik, dan **Lingkaran**, yaitu kelompok kecil teman yang saling melihat progres kebiasaan yang sengaja dibagikan.

| Komponen | Teknologi | Folder |
|---|---|---|
| Backend API | Laravel 12, Sanctum, MySQL | `backend` |
| Aplikasi web | Vue 3, Vite, Tailwind CSS, Pinia | `web` |
| Aplikasi mobile | Flutter | `mobile` |

Dokumen perancangan: [SRS](docs/SRS.md) · [ERD](docs/ERD.md)

## Fitur

- Kebiasaan jenis centang (selesai atau belum) dan hitungan (misalnya 8 gelas air), dengan frekuensi setiap hari, hari tertentu, atau sekian kali per minggu
- Check-in untuk hari ini dan susulan sampai dua hari ke belakang, aman dikirim ulang tanpa tercatat ganda
- Streak harian yang melewati hari tidak terjadwal, streak mingguan untuk frekuensi per minggu, streak terpanjang, dan persentase keberhasilan
- Layar Hari Ini, heatmap setahun per kebiasaan, dan laporan bulanan
- Lingkaran dengan kode undangan: anggota hanya melihat kebiasaan yang dibagikan, tanpa catatan pribadi
- Email rekap mingguan otomatis setiap Senin pukul 07.00 WIB
- Seluruh tanggal mengikuti zona waktu Asia/Jakarta dan pesan kesalahan berbahasa Indonesia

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

### Tes

```bash
php artisan test
```

158 tes fitur dan unit, memakai database `rutinku_test`. Logika streak diuji dengan skenario kalender dan waktu yang dibekukan (`Carbon::setTestNow`), termasuk pergantian hari tepat setelah tengah malam WIB.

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