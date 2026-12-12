# Entity Relationship Diagram (ERD) — Rutinku

Versi 1.0 · 7 Desember 2026

```mermaid
erDiagram
    users ||--o{ habits : "memiliki"
    habits ||--o{ check_ins : "dicatat"
    users ||--o{ circles : "memiliki (owner)"
    circles ||--o{ circle_members : "beranggotakan"
    users ||--o{ circle_members : "bergabung"
    circles ||--o{ circle_habits : "menampilkan"
    habits ||--o{ circle_habits : "dibagikan"

    users {
        bigint id PK
        varchar name
        varchar email UK
        varchar password
        boolean weekly_recap
        date last_recap_week
        timestamp email_verified_at
        varchar remember_token
        timestamp created_at
        timestamp updated_at
    }

    habits {
        bigint id PK
        bigint user_id FK
        varchar name
        varchar emoji
        char color
        enum goal_type
        smallint target_count
        varchar unit
        enum frequency_type
        json days_of_week
        tinyint times_per_week
        time reminder_time
        date start_date
        timestamp archived_at
        timestamp created_at
        timestamp updated_at
    }

    check_ins {
        bigint id PK
        bigint habit_id FK
        date check_date
        smallint count
        varchar note
        timestamp created_at
        timestamp updated_at
    }

    circles {
        bigint id PK
        bigint owner_id FK
        varchar name
        char invite_code UK
        timestamp created_at
        timestamp updated_at
    }

    circle_members {
        bigint id PK
        bigint circle_id FK
        bigint user_id FK
        timestamp joined_at
    }

    circle_habits {
        bigint id PK
        bigint circle_id FK
        bigint habit_id FK
        timestamp shared_at
    }
```

## Rincian Tabel

### users

Tabel bawaan Laravel dengan satu kolom tambahan.

| Kolom | Tipe | Keterangan |
|---|---|---|
| weekly_recap | boolean, bawaan `true` | Menerima email rekap mingguan atau tidak |
| last_recap_week | date, nullable | Senin dari minggu terakhir yang rekapnya sudah dikirim, mencegah email ganda |

### habits

| Kolom | Tipe | Keterangan |
|---|---|---|
| id | bigint unsigned, PK | |
| user_id | bigint unsigned, FK → users.id | `cascadeOnDelete` |
| name | varchar(60) | Unik per pengguna (dicek di aplikasi, tanpa membedakan huruf besar-kecil) |
| emoji | varchar(16) | Contoh: 💧, 📖, 🏃 |
| color | char(7) | Kode heksadesimal dari palet, contoh `#22C55E` |
| goal_type | enum(`check`, `count`) | Jenis centang atau hitungan |
| target_count | smallint unsigned, bawaan 1 | Selalu 1 untuk `check`; 2–999 untuk `count` |
| unit | varchar(20), nullable | Wajib untuk `count`, contoh `gelas` |
| frequency_type | enum(`daily`, `weekdays`, `times_per_week`) | |
| days_of_week | json, nullable | Wajib untuk `weekdays`, contoh `[1,3,5]` (1 = Senin) |
| times_per_week | tinyint unsigned, nullable | Wajib untuk `times_per_week`, 1–6 |
| reminder_time | time, nullable | Jam pengingat lokal di perangkat |
| start_date | date | Tanggal dibuat (Asia/Jakarta) |
| archived_at | timestamp, nullable | Terisi jika diarsipkan |
| created_at, updated_at | timestamp | |

Indeks: `(user_id, archived_at)`.

### check_ins

| Kolom | Tipe | Keterangan |
|---|---|---|
| id | bigint unsigned, PK | |
| habit_id | bigint unsigned, FK → habits.id | `cascadeOnDelete` |
| check_date | date | Tanggal pelaksanaan, bukan waktu pencatatan |
| count | smallint unsigned | 1 untuk `check`; 1–999 untuk `count` |
| note | varchar(255), nullable | Catatan pribadi, tidak pernah tampil di Lingkaran |
| created_at, updated_at | timestamp | |

Indeks unik: `(habit_id, check_date)` sebagai penjaga dari check-in ganda.

### circles

| Kolom | Tipe | Keterangan |
|---|---|---|
| id | bigint unsigned, PK | |
| owner_id | bigint unsigned, FK → users.id | `cascadeOnDelete` |
| name | varchar(50) | |
| invite_code | char(8), unik | Tanpa karakter 0, O, 1, I, L |
| created_at, updated_at | timestamp | |

### circle_members

| Kolom | Tipe | Keterangan |
|---|---|---|
| id | bigint unsigned, PK | |
| circle_id | bigint unsigned, FK → circles.id | `cascadeOnDelete` |
| user_id | bigint unsigned, FK → users.id | `cascadeOnDelete` |
| joined_at | timestamp | |

Indeks unik: `(circle_id, user_id)`. Pemilik juga tercatat sebagai anggota.

### circle_habits

| Kolom | Tipe | Keterangan |
|---|---|---|
| id | bigint unsigned, PK | |
| circle_id | bigint unsigned, FK → circles.id | `cascadeOnDelete` |
| habit_id | bigint unsigned, FK → habits.id | `cascadeOnDelete` |
| shared_at | timestamp | |

Indeks unik: `(circle_id, habit_id)`. Aturan bahwa pemilik kebiasaan harus anggota Lingkaran dijaga di aplikasi; saat anggota keluar, baris miliknya di tabel ini ikut dihapus.

## Tabel Pendukung Laravel

`password_reset_tokens`, `sessions`, `cache`, `cache_locks`, `jobs`, `job_batches`, `failed_jobs`, dan `personal_access_tokens` (Sanctum) dibuat oleh Laravel dan tidak digambar di diagram.

## Urutan Migration

1. Tambah kolom `weekly_recap` ke `users`
2. `habits`
3. `check_ins`
4. `circles`
5. `circle_members`
6. `circle_habits`
