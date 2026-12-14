# Rutinku Web

Aplikasi web Rutinku untuk mencatat kebiasaan harian, melihat streak dan riwayat setahun, membaca laporan bulanan, dan saling pantau progres lewat Lingkaran. Web ini memakai API dari folder [`backend`](../backend).

## Fitur

- **Hari Ini**: daftar kebiasaan yang terjadwal hari ini, lengkap dengan tombol centang atau penghitung +1/− untuk kebiasaan bertarget jumlah.
- **Kebiasaan**: tambah, ubah, arsipkan, pulihkan, dan hapus kebiasaan. Frekuensinya bisa setiap hari, hari tertentu, atau sekian kali seminggu. Maksimal 20 kebiasaan aktif.
- **Detail kebiasaan**: streak saat ini, streak terpanjang, persentase keberhasilan, dan heatmap setahun bergaya grafik kontribusi GitHub.
- **Laporan bulanan**: grafik batang harian (selesai, sebagian, terlewat) dan persentase keberhasilan tiap kebiasaan.
- **Lingkaran**: buat lingkaran atau gabung dengan kode undangan, bagikan kebiasaan, dan lihat progres hari ini serta 7 hari terakhir setiap anggota.
- **Profil**: ubah nama dan email, atur rekap mingguan lewat email, dan ganti kata sandi.

## Teknologi

| Bagian | Pilihan |
| --- | --- |
| Framework | Vue 3 (Composition API, `<script setup>`) |
| Build tool | Vite 8 |
| Routing | Vue Router 5 dengan navigation guard untuk halaman yang butuh login |
| State | Pinia (sesi dan data pengguna) |
| HTTP | Axios dengan interceptor token Bearer, penanganan 401, dan batas waktu 15 detik |
| Styling | Tailwind CSS v4 lewat `@tailwindcss/vite`, font Plus Jakarta Sans |

## Kebutuhan

- Node.js 20.19 atau lebih baru (disarankan Node 22)
- Backend Rutinku berjalan di `http://127.0.0.1:8000` (lihat README backend)

## Menjalankan secara lokal

```bash
cd web
npm install
cp .env.example .env    # di PowerShell: copy .env.example .env
npm run dev
```

Buka `http://localhost:5173`. Di halaman Masuk, klik **Isi akun demo** untuk login sebagai `leeah@rutinku.test` dengan kata sandi `rahasia123`. Akun demo dibuat oleh `php artisan db:seed --class=DemoDataSeeder` di backend. Akun demo lain: `dylan@rutinku.test` dan `bima@rutinku.test`, dengan kata sandi yang sama.

## Variabel lingkungan

| Nama | Keterangan | Bawaan |
| --- | --- | --- |
| `VITE_API_URL` | Alamat dasar API backend | `http://127.0.0.1:8000/api` |

## Build produksi

```bash
npm run build     # hasil di folder dist
npm run preview   # coba hasil build di http://localhost:4173
```

## Struktur folder

```
src/
├── components/   # BaseModal, ConfirmModal, HabitFormModal, HabitHeatmap, CircleFormModal
├── layouts/      # AppLayout: sidebar dan area konten
├── lib/          # api.js: instance Axios, pesan error, error validasi per field
├── pages/        # satu file per halaman
├── router/       # daftar route dan guard login
├── stores/       # auth.js: token, data pengguna, login, logout
└── utils/        # format tanggal, label frekuensi, pilihan warna dan emoji kebiasaan
```

## Catatan desain

- Status setiap hari (selesai, sebagian, terlewat, tidak terjadwal) dihitung di backend oleh `StreakCalculator`. Web hanya menampilkannya, jadi aturan streak tetap satu sumber dan sudah teruji di tes backend.
- Token disimpan di `localStorage`. Kalau API membalas 401, sesi dibersihkan dan pengguna diarahkan ke halaman Masuk.
- Semua pesan error ditampilkan dalam bahasa Indonesia sesuai respons validasi backend.

## CI

Workflow [Web Build](../.github/workflows/web-build.yml) menjalankan `npm ci` dan `npm run build` setiap ada perubahan di folder `web`, lalu menyimpan folder `dist` sebagai artifact selama 7 hari.