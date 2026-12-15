# Rutinku Mobile

Aplikasi Android Rutinku untuk mencatat kebiasaan langsung dari HP, menerima pengingat sesuai jam setiap kebiasaan, dan melihat progres teman di Lingkaran. Aplikasi ini memakai API dari folder [`backend`](../backend).

## Fitur

- **Masuk dan daftar**: token disimpan di perangkat, jadi aplikasi langsung terbuka tanpa login ulang. Ada tombol **Isi akun demo** untuk mencoba cepat.
- **Hari Ini**: kartu progres harian, tombol centang untuk kebiasaan biasa, tombol −/+1 dengan progress bar untuk kebiasaan bertarget jumlah, streak 🔥, dan progres mingguan untuk kebiasaan "sekian kali seminggu". Tarik layar ke bawah untuk memuat ulang.
- **Pengingat lokal**: notifikasi muncul di jam pengingat setiap kebiasaan, setiap hari atau hanya di hari terjadwal. Jadwal dibuat di perangkat, sehingga tetap muncul walaupun aplikasi ditutup, dan dipasang ulang setelah HP di-restart.
- **Lingkaran**: daftar lingkaran, gabung dengan kode undangan, buat lingkaran baru, salin kode, bagikan atau berhenti membagikan kebiasaan, keluar dari lingkaran, dan progres setiap anggota lengkap dengan 7 hari terakhir.
- **Akun**: data pengguna, sakelar pengingat, notifikasi uji, dan keluar.

## Teknologi

| Bagian | Pilihan |
| --- | --- |
| Framework | Flutter 3.41.9 (Dart 3.11), Material 3 |
| HTTP | `http` dengan batas waktu 15 detik dan pesan error berbahasa Indonesia |
| Penyimpanan token | `shared_preferences` |
| State | `ChangeNotifier` + `ListenableBuilder`, tanpa paket state tambahan |
| Notifikasi | `flutter_local_notifications` 22.3.3 + `timezone` (zona Asia/Jakarta, sama dengan backend) |

## Menjalankan secara lokal

1. Jalankan backend di laptop (`php artisan serve`) dan isi data demo dengan `php artisan db:seed --class=DemoDataSeeder`.
2. Nyalakan emulator Android, lalu jalankan:

```bash
cd mobile
flutter pub get
flutter run
```

Dari dalam emulator, alamat `127.0.0.1` milik laptop diakses lewat `10.0.2.2`, sehingga alamat API bawaannya adalah `http://10.0.2.2:8000/api`. Untuk HP fisik di jaringan Wi-Fi yang sama, jalankan backend dengan `php artisan serve --host=0.0.0.0`, lalu arahkan aplikasi ke IP laptop:

```bash
flutter run --dart-define=API_BASE_URL=http://192.168.1.10:8000/api
```

Akun demo: `leeah@rutinku.test`, `dylan@rutinku.test`, atau `bima@rutinku.test`, dengan kata sandi `rahasia123`.

## Pengingat

Jam pengingat diatur di form kebiasaan versi web. Di aplikasi, buka tab **Akun**, lalu nyalakan **Pengingat kebiasaan**. Android 13 ke atas akan meminta izin notifikasi. Jadwal diperbarui otomatis setiap aplikasi dibuka, dan bisa diperbarui manual lewat tombol **Sinkronkan**. Pengingat memakai mode tidak presisi (`inexactAllowWhileIdle`), sehingga tidak membutuhkan izin alarm tepat waktu. Akibatnya, notifikasi bisa muncul beberapa menit lebih lambat dari jam yang diatur.

## Struktur folder

```
lib/
├── config.dart          # alamat API (bisa diganti lewat --dart-define)
├── main.dart            # pemilihan layar sesuai status login
├── models/              # User, TodayData, ReminderHabit, CircleDetail, dan lainnya
├── screens/             # masuk, Hari Ini, Lingkaran, detail lingkaran, Akun
├── services/            # ApiClient dan ReminderService
├── state/               # AuthState dan ReminderState (ChangeNotifier)
├── utils/format.dart    # tanggal Indonesia, label frekuensi dan streak, warna hex
└── widgets/common.dart  # logo dan banner error
```

## Tes

```bash
flutter analyze
flutter test
```

Tes mencakup layar masuk, pembacaan data API (Hari Ini, Lingkaran, pengingat), perhitungan jadwal pengingat berikutnya, dan util format.

## CI

Workflow [Mobile Checks](../.github/workflows/mobile-checks.yml) menjalankan `flutter analyze` dan `flutter test` dengan Flutter 3.41.9 setiap ada perubahan di folder `mobile`.