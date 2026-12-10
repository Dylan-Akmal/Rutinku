# Rutinku

[![Backend Tests](https://github.com/Dylan-Akmal/Rutinku/actions/workflows/backend-tests.yml/badge.svg)](https://github.com/Dylan-Akmal/Rutinku/actions/workflows/backend-tests.yml)

Habit tracker dengan streak, statistik, dan Lingkaran untuk saling menjaga semangat bersama teman.

| Komponen | Teknologi | Folder |
|---|---|---|
| Backend API | Laravel 12, Sanctum, MySQL | `backend` |
| Aplikasi web | Vue 3, Vite, Tailwind CSS, Pinia | `web` |
| Aplikasi mobile | Flutter | `mobile` |

Dokumen perancangan: [SRS](docs/SRS.md) · [ERD](docs/ERD.md)

> Proyek sedang dikembangkan.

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
php artisan serve
```

API berjalan di `http://127.0.0.1:8000/api`. Cek dengan membuka `http://127.0.0.1:8000/api/health`.

Menjalankan tes (memakai database `rutinku_test`):

```bash
php artisan test
```

## Endpoint API

Semua endpoint menerima dan mengembalikan JSON. Endpoint bertanda 🔒 memerlukan header `Authorization: Bearer <token>`.

| Metode | Endpoint | Keterangan |
|---|---|---|
| GET | `/api/health` | Cek kesehatan layanan |
| POST | `/api/auth/register` | Daftar akun, mengembalikan token |
| POST | `/api/auth/login` | Masuk, mengembalikan token (dibatasi 10 percobaan per menit) |
| POST | `/api/auth/logout` 🔒 | Keluar, mencabut token yang sedang dipakai |
| GET | `/api/me` 🔒 | Lihat profil |
| PUT | `/api/me` 🔒 | Ubah nama, email, atau pilihan rekap mingguan |
| PUT | `/api/me/password` 🔒 | Ubah kata sandi dan keluarkan sesi di perangkat lain |

## Lisensi

[MIT](LICENSE)