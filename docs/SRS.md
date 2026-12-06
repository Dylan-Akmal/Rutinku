# Software Requirements Specification (SRS) — Rutinku

Versi 1.0 · 7 Desember 2026 · Penyusun: Dylan Akmal Adi Mahendra

## 1. Pendahuluan

### 1.1 Tujuan

Dokumen ini menjelaskan kebutuhan perangkat lunak Rutinku, aplikasi pelacak kebiasaan (habit tracker) yang membantu pengguna membangun kebiasaan baik secara konsisten melalui pencatatan harian, perhitungan streak, statistik, dan lingkaran teman untuk saling menjaga semangat.

### 1.2 Lingkup produk

Rutinku terdiri dari tiga komponen yang memakai satu backend yang sama:

| Komponen | Teknologi | Peran utama |
|---|---|---|
| Backend API | Laravel 12, Sanctum, MySQL | Data, aturan bisnis, perhitungan streak dan statistik, email rekap |
| Aplikasi mobile | Flutter | Pencatatan harian (layar Hari Ini), pengingat lokal, Lingkaran |
| Aplikasi web | Vue 3, Vite, Tailwind CSS, Pinia | Pengelolaan kebiasaan, heatmap setahun, laporan bulanan, Lingkaran |

Kedua aplikasi klien dipakai oleh pengguna yang sama dan dapat melakukan semua fungsi. Bedanya ada pada penekanan: mobile untuk dibuka cepat setiap hari, web untuk melihat gambaran besar.

### 1.3 Definisi

| Istilah | Arti |
|---|---|
| Kebiasaan (habit) | Aktivitas berulang yang ingin dibangun pengguna, misalnya olahraga pagi atau minum air |
| Jenis centang | Kebiasaan yang cukup ditandai selesai atau belum (target 1) |
| Jenis hitungan | Kebiasaan dengan target angka per hari, misalnya 8 gelas atau 20 halaman |
| Check-in | Catatan pelaksanaan kebiasaan pada satu tanggal |
| Hari terjadwal | Tanggal ketika kebiasaan memang harus dilakukan sesuai frekuensinya |
| Selesai | Check-in yang jumlahnya mencapai target harian |
| Streak | Rangkaian hari (atau minggu) terjadwal berturut-turut yang selesai |
| Lingkaran | Kelompok kecil pengguna yang saling melihat progres kebiasaan yang dibagikan |
| Kode undangan | Kode 8 karakter untuk bergabung ke sebuah Lingkaran |

## 2. Deskripsi Umum

### 2.1 Pengguna

Rutinku hanya memiliki satu peran, yaitu **pengguna**. Setiap pengguna hanya bisa mengakses kebiasaan dan check-in miliknya sendiri. Satu-satunya pengecualian adalah kebiasaan yang sengaja ia bagikan ke Lingkaran: anggota Lingkaran tersebut dapat melihat ringkasan progresnya (tanpa catatan pribadi).

### 2.2 Lingkungan operasi

Backend berjalan di PHP 8.2 dengan MySQL 8. Aplikasi web berjalan di peramban modern. Aplikasi mobile ditargetkan untuk Android (diuji di emulator Pixel 8). Seluruh tanggal memakai zona waktu **Asia/Jakarta**.

### 2.3 Batasan

Satu zona waktu untuk seluruh aplikasi (Asia/Jakarta). Pengingat memakai notifikasi lokal di perangkat, bukan push dari server. Statistik dihitung saat diminta (tidak disimpan), dengan batas 20 kebiasaan aktif per pengguna agar perhitungan tetap ringan.

### 2.4 Di luar cakupan MVP

Push notification dari server (FCM), lencana atau gamifikasi, mode offline dengan sinkronisasi, integrasi Google Fit atau Health Connect, feed sosial atau komentar, zona waktu per pengguna, penghapusan akun, dan login dengan Google.

## 3. Kebutuhan Fungsional

### 3.1 Autentikasi dan profil

| Kode | Kebutuhan |
|---|---|
| FR-AUTH-01 | Pengguna dapat mendaftar dengan nama, email unik, kata sandi (minimal 8 karakter), dan konfirmasi kata sandi |
| FR-AUTH-02 | Pengguna dapat masuk dengan email dan kata sandi, lalu menerima token Sanctum |
| FR-AUTH-03 | Pengguna dapat melihat profilnya sendiri |
| FR-AUTH-04 | Pengguna dapat mengubah nama, email, dan pilihan menerima email rekap mingguan |
| FR-AUTH-05 | Pengguna dapat mengubah kata sandi dengan memasukkan kata sandi lama |
| FR-AUTH-06 | Pengguna dapat keluar; token yang sedang dipakai dicabut |

### 3.2 Kebiasaan

| Kode | Kebutuhan |
|---|---|
| FR-HAB-01 | Pengguna dapat membuat kebiasaan dengan nama, emoji, warna, jenis (centang atau hitungan), target dan satuan (untuk hitungan), frekuensi, serta jam pengingat opsional |
| FR-HAB-02 | Frekuensi dapat berupa setiap hari, hari tertentu dalam seminggu, atau sekian kali per minggu |
| FR-HAB-03 | Pengguna dapat melihat daftar kebiasaan aktif atau yang diarsipkan |
| FR-HAB-04 | Pengguna dapat melihat detail kebiasaan beserta statistiknya |
| FR-HAB-05 | Pengguna dapat mengubah kebiasaan |
| FR-HAB-06 | Pengguna dapat mengarsipkan dan memulihkan kebiasaan; riwayat check-in tetap tersimpan |
| FR-HAB-07 | Pengguna dapat menghapus kebiasaan secara permanen beserta seluruh check-in-nya, setelah konfirmasi |

### 3.3 Check-in

| Kode | Kebutuhan |
|---|---|
| FR-CHK-01 | Pengguna dapat mencatat check-in untuk hari ini dan susulan sampai dua hari ke belakang |
| FR-CHK-02 | Untuk jenis hitungan, pengguna dapat mengisi jumlah (misalnya 5 dari 8 gelas) dan mengubahnya kembali di hari yang sama |
| FR-CHK-03 | Pengguna dapat menambahkan catatan singkat pada check-in |
| FR-CHK-04 | Pengguna dapat membatalkan check-in |
| FR-CHK-05 | Pengguna dapat melihat layar **Hari Ini**: daftar kebiasaan yang terjadwal hari ini, status masing-masing, dan ringkasan "x dari y selesai" |

### 3.4 Statistik dan laporan

| Kode | Kebutuhan |
|---|---|
| FR-STA-01 | Sistem menampilkan streak saat ini dan streak terpanjang untuk setiap kebiasaan |
| FR-STA-02 | Sistem menampilkan persentase keberhasilan 30 hari terakhir dan total check-in selesai |
| FR-STA-03 | Sistem menampilkan heatmap satu tahun per kebiasaan |
| FR-STA-04 | Sistem menampilkan laporan bulanan: persentase keberhasilan per kebiasaan, keseluruhan, dan per hari |
| FR-STA-05 | Sistem mengirim email rekap mingguan setiap Senin pukul 07.00 WIB kepada pengguna yang mengaktifkannya |

### 3.5 Lingkaran

| Kode | Kebutuhan |
|---|---|
| FR-CIR-01 | Pengguna dapat membuat Lingkaran; pembuatnya menjadi pemilik sekaligus anggota pertama |
| FR-CIR-02 | Sistem membuat kode undangan unik 8 karakter untuk setiap Lingkaran |
| FR-CIR-03 | Pengguna dapat bergabung ke Lingkaran dengan memasukkan kode undangan |
| FR-CIR-04 | Anggota dapat membagikan kebiasaannya sendiri ke Lingkaran dan berhenti membagikannya |
| FR-CIR-05 | Anggota dapat melihat daftar anggota beserta kebiasaan yang dibagikan: nama, emoji, status hari ini, streak saat ini, dan progres 7 hari terakhir |
| FR-CIR-06 | Pemilik dapat mengganti nama Lingkaran, membuat ulang kode undangan, mengeluarkan anggota, dan menghapus Lingkaran |
| FR-CIR-07 | Anggota (selain pemilik) dapat keluar dari Lingkaran |

## 4. Aturan Bisnis

### 4.1 Kebiasaan

| Kode | Aturan |
|---|---|
| BR-HAB-01 | Nama 1–60 karakter dan tidak boleh sama dengan kebiasaan lain milik pengguna yang sama (tanpa membedakan huruf besar-kecil) |
| BR-HAB-02 | Warna dipilih dari palet 8 warna yang sudah ditentukan (kode heksadesimal) |
| BR-HAB-03 | Jenis centang selalu bertarget 1. Jenis hitungan bertarget 2–999 dan wajib memiliki satuan (maksimal 20 karakter) |
| BR-HAB-04 | Frekuensi hari tertentu wajib memilih 1–6 hari (1 = Senin sampai 7 = Minggu); jika ingin ketujuh hari, gunakan frekuensi setiap hari |
| BR-HAB-05 | Frekuensi sekian kali per minggu bernilai 1–6 kali |
| BR-HAB-06 | Satu pengguna maksimal memiliki 20 kebiasaan aktif (yang diarsipkan tidak dihitung) |
| BR-HAB-07 | Tanggal mulai kebiasaan adalah tanggal pembuatannya dan tidak dapat diubah |
| BR-HAB-08 | Perubahan frekuensi atau target berlaku untuk seluruh riwayat saat statistik dihitung ulang |

### 4.2 Check-in

| Kode | Aturan |
|---|---|
| BR-CHK-01 | Tanggal check-in harus di antara dua hari lalu dan hari ini, serta tidak boleh sebelum tanggal mulai kebiasaan |
| BR-CHK-02 | Satu kebiasaan hanya memiliki satu check-in per tanggal; mengirim ulang ke tanggal yang sama akan memperbarui, bukan menambah |
| BR-CHK-03 | Jenis centang selalu menyimpan jumlah 1. Jenis hitungan menyimpan jumlah 1–999 dan dianggap **selesai** jika jumlah ≥ target |
| BR-CHK-04 | Check-in boleh dicatat di hari yang tidak terjadwal (dihitung sebagai catatan tambahan, tidak memengaruhi streak harian) |
| BR-CHK-05 | Kebiasaan yang diarsipkan tidak dapat menerima check-in baru |
| BR-CHK-06 | Catatan maksimal 255 karakter |

### 4.3 Streak dan statistik

| Kode | Aturan |
|---|---|
| BR-STR-01 | Untuk frekuensi setiap hari dan hari tertentu, streak dihitung dalam **hari**: jumlah hari terjadwal berturut-turut yang selesai, mundur dari hari ini. Hari yang tidak terjadwal dilewati, tidak memutus streak |
| BR-STR-02 | Hari ini yang belum selesai tidak memutus streak. Streak baru putus jika ada hari terjadwal sebelum hari ini yang tidak selesai |
| BR-STR-03 | Untuk frekuensi sekian kali per minggu, streak dihitung dalam **minggu** (Senin–Minggu): jumlah minggu berturut-turut yang mencapai target. Minggu berjalan yang belum mencapai target tidak memutus streak |
| BR-STR-04 | Pada minggu pertama (minggu yang memuat tanggal mulai), target mingguan disesuaikan menjadi nilai terkecil antara target dan sisa hari di minggu itu |
| BR-STR-05 | Hari atau minggu sebelum tanggal mulai tidak dihitung |
| BR-STR-06 | Masa arsip tidak membekukan streak; hari terjadwal yang terlewat selama diarsipkan tetap memutus streak |
| BR-STR-07 | Persentase keberhasilan 30 hari = hari terjadwal yang selesai ÷ hari terjadwal dalam 30 hari terakhir (sejak tanggal mulai jika lebih baru). Hari ini hanya dihitung jika sudah selesai. Untuk frekuensi mingguan dipakai 12 minggu terakhir |
| BR-STR-08 | Status heatmap per tanggal: `done`, `partial` (jenis hitungan, belum mencapai target), `missed` (terjadwal, tidak selesai, sudah lewat), `rest` (tidak terjadwal), `pending` (hari ini, belum selesai), `future`, atau `before_start` |

### 4.4 Lingkaran

| Kode | Aturan |
|---|---|
| BR-CIR-01 | Nama Lingkaran 3–50 karakter |
| BR-CIR-02 | Kode undangan terdiri dari 8 karakter huruf besar dan angka, tanpa karakter yang mudah tertukar (0, O, 1, I, L), dan unik |
| BR-CIR-03 | Satu Lingkaran maksimal 10 anggota, termasuk pemilik |
| BR-CIR-04 | Satu pengguna maksimal tergabung di 5 Lingkaran (dibuat maupun diikuti) |
| BR-CIR-05 | Bergabung dengan kode yang salah menghasilkan 404; sudah menjadi anggota atau Lingkaran penuh menghasilkan 409 |
| BR-CIR-06 | Pemilik tidak dapat keluar; ia hanya dapat menghapus Lingkaran |
| BR-CIR-07 | Hanya kebiasaan milik sendiri yang dapat dibagikan, dan hanya ke Lingkaran tempat ia menjadi anggota |
| BR-CIR-08 | Saat anggota keluar atau dikeluarkan, semua kebiasaannya yang dibagikan ke Lingkaran itu ikut dilepas |
| BR-CIR-09 | Kebiasaan yang diarsipkan tidak ditampilkan di Lingkaran. Catatan check-in dan jam pengingat tidak pernah ditampilkan ke anggota lain |
| BR-CIR-10 | Pengguna yang bukan anggota mendapat 404 saat mengakses Lingkaran |

## 5. Antarmuka API

Semua endpoint berawalan `/api`, menerima dan mengembalikan JSON. Endpoint selain kesehatan, daftar, dan masuk memerlukan header `Authorization: Bearer <token>`.

| Metode | Endpoint | Fungsi |
|---|---|---|
| GET | `/health` | Cek kesehatan layanan |
| POST | `/auth/register` | Daftar |
| POST | `/auth/login` | Masuk |
| POST | `/auth/logout` | Keluar |
| GET | `/me` | Profil |
| PUT | `/me` | Ubah profil dan pilihan rekap mingguan |
| PUT | `/me/password` | Ubah kata sandi |
| GET | `/today` | Kebiasaan terjadwal hari ini beserta status dan ringkasan |
| GET | `/habits?status=active\|archived` | Daftar kebiasaan |
| POST | `/habits` | Buat kebiasaan |
| GET | `/habits/{habit}` | Detail kebiasaan dan statistik |
| PUT | `/habits/{habit}` | Ubah kebiasaan |
| DELETE | `/habits/{habit}` | Hapus permanen |
| POST | `/habits/{habit}/archive` | Arsipkan |
| POST | `/habits/{habit}/restore` | Pulihkan dari arsip |
| PUT | `/habits/{habit}/check-ins/{date}` | Catat atau perbarui check-in pada tanggal (YYYY-MM-DD) |
| DELETE | `/habits/{habit}/check-ins/{date}` | Batalkan check-in |
| GET | `/habits/{habit}/heatmap?year=` | Status per tanggal selama satu tahun |
| GET | `/reports/monthly?month=YYYY-MM` | Laporan bulanan |
| GET | `/circles` | Lingkaran yang diikuti |
| POST | `/circles` | Buat Lingkaran |
| POST | `/circles/join` | Bergabung dengan kode undangan |
| GET | `/circles/{circle}` | Detail: anggota dan progres kebiasaan yang dibagikan |
| PUT | `/circles/{circle}` | Ganti nama (pemilik) |
| DELETE | `/circles/{circle}` | Hapus Lingkaran (pemilik) |
| POST | `/circles/{circle}/invite-code` | Buat ulang kode undangan (pemilik) |
| POST | `/circles/{circle}/leave` | Keluar dari Lingkaran (bukan pemilik) |
| DELETE | `/circles/{circle}/members/{user}` | Keluarkan anggota (pemilik) |
| POST | `/circles/{circle}/habits` | Bagikan kebiasaan sendiri |
| DELETE | `/circles/{circle}/habits/{habit}` | Berhenti membagikan kebiasaan |

Kode status yang dipakai: 200, 201, 204, 401 (belum masuk), 404 (tidak ditemukan atau bukan milik pengguna), 409 (bentrok aturan, misalnya Lingkaran penuh), 422 (validasi gagal), 429 (terlalu banyak percobaan).

## 6. Kebutuhan Non-Fungsional

| Kode | Kebutuhan |
|---|---|
| NFR-01 Keamanan | Autentikasi token Sanctum; kata sandi di-hash; data milik pengguna lain menghasilkan 404, bukan 403, agar keberadaannya tidak bocor |
| NFR-02 Pembatasan | Masuk dibatasi 10 percobaan per menit; bergabung ke Lingkaran dibatasi 10 percobaan per menit untuk mencegah tebak kode |
| NFR-03 Privasi | Kebiasaan bersifat privat secara bawaan; hanya yang dibagikan secara sadar yang terlihat oleh anggota Lingkaran |
| NFR-04 Konsistensi data | Indeks unik pada (kebiasaan, tanggal) mencegah check-in ganda; bergabung ke Lingkaran memakai transaksi agar batas anggota tidak terlampaui |
| NFR-05 Kinerja | Endpoint Hari Ini dan detail kebiasaan merespons di bawah 500 ms untuk 20 kebiasaan dengan riwayat satu tahun |
| NFR-06 Bahasa | Pesan kesalahan dan antarmuka berbahasa Indonesia; format tanggal Indonesia |
| NFR-07 Kualitas | Tes otomatis PHPUnit (fitur dan unit) dengan database MySQL terpisah; logika streak diuji dengan waktu tetap (`Carbon::setTestNow`) |
| NFR-08 CI | Tiga workflow GitHub Actions: Backend Tests, Web Build, Mobile Checks |
| NFR-09 Dokumentasi | README berisi gambaran, tangkapan layar, cara menjalankan, dan daftar endpoint; README terpisah di folder web dan mobile |

## 7. Rancangan Layar

**Mobile (Flutter):** Masuk/Daftar, Hari Ini (daftar kebiasaan terjadwal dengan tombol centang atau tombol tambah jumlah, ringkasan di atas), Detail Kebiasaan (streak, persentase, heatmap beberapa bulan terakhir), Form Kebiasaan, Daftar Lingkaran, Detail Lingkaran, Gabung Lingkaran, Akun. Navigasi bawah: Hari Ini, Kebiasaan, Lingkaran, Akun.

**Web (Vue 3):** Masuk/Daftar, Dasbor (ringkasan hari ini dan streak teratas), Kebiasaan (daftar, cari, tambah, ubah, arsip, hapus), Detail Kebiasaan (heatmap setahun penuh), Laporan Bulanan (grafik per hari dan per kebiasaan), Lingkaran, Profil.

## 8. Urutan Pengerjaan

1. Dokumen SRS dan ERD
2. Setup backend: Laravel 12, Sanctum, endpoint kesehatan
3. Migration, model, dan relasi
4. Autentikasi beserta tesnya, workflow Backend Tests
5. CRUD kebiasaan dan arsip beserta tesnya
6. Check-in dan layar Hari Ini beserta tesnya
7. StreakCalculator dan statistik beserta tesnya
8. Heatmap dan laporan bulanan beserta tesnya
9. Rekap mingguan terjadwal
10. Lingkaran beserta tesnya
11. DemoDataSeeder
12. Aplikasi web Vue 3, workflow Web Build
13. Aplikasi mobile Flutter, workflow Mobile Checks
14. README dengan tangkapan layar, rilis v1.0.0, repo publik, entri Proyek LinkedIn
