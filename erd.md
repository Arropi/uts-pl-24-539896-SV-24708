# ERD: Fitur Log Observasi Lapangan Koloni Karang

## Diagram Relasi Entitas

```mermaid
erDiagram
    users ||--o{ coral_observations : "mencatat"
    coral_colonies ||--o{ coral_observations : "memiliki"

    users {
        bigint id PK
        string name
        string email UK
        string password
        timestamp created_at
        timestamp updated_at
    }

    coral_colonies {
        bigint id PK
        string kode_fragmen UK
        string spesies_ilmiah
        string zona_terumbu
        decimal kedalaman_meter
        uint persentase_hidup
        string status_kesehatan
        text catatan_observasi "nullable"
        timestamp created_at
        timestamp updated_at
    }

    coral_observations {
        bigint id PK
        bigint coral_colony_id FK "NOT NULL, UK(coral_colony_id, tanggal_observasi)"
        bigint user_id FK "NOT NULL"
        date tanggal_observasi "NOT NULL, UK(coral_colony_id, tanggal_observasi)"
        decimal suhu_air_celsius "DECIMAL(4,1), NOT NULL"
        tinyint persentase_hidup "UNSIGNED, NOT NULL"
        text catatan "NULLABLE"
        timestamp created_at
        timestamp updated_at
    }
```

## Detail Tabel Baru: `coral_observations`

| Kolom | Tipe Data | Constraint | Keterangan |
| --- | --- | --- | --- |
| `id` | `BIGINT UNSIGNED` | `PRIMARY KEY`, `AUTO_INCREMENT` | Identitas unik log observasi |
| `coral_colony_id` | `BIGINT UNSIGNED` | `NOT NULL`, `FOREIGN KEY -> coral_colonies(id) ON DELETE CASCADE` | Koloni karang yang diamati |
| `user_id` | `BIGINT UNSIGNED` | `NOT NULL`, `FOREIGN KEY -> users(id) ON DELETE CASCADE` | Peneliti yang mencatat observasi |
| `tanggal_observasi` | `DATE` | `NOT NULL` | Tanggal penyelaman / pengamatan (`YYYY-MM-DD`) |
| `suhu_air_celsius` | `DECIMAL(4,1)` | `NOT NULL` | Suhu air laut saat pengamatan dalam °C |
| `persentase_hidup` | `TINYINT UNSIGNED` | `NOT NULL` | Persentase jaringan hidup koloni (0–100) |
| `catatan` | `TEXT` | `NULLABLE` | Catatan lapangan opsional peneliti |
| `created_at` | `TIMESTAMP` | `NULLABLE` | Waktu pencatatan dibuat |
| `updated_at` | `TIMESTAMP` | `NULLABLE` | Waktu terakhir diperbarui |

## Relasi dan Aturan Integritas Database

1. **`coral_colonies` (1) → `coral_observations` (N)**:
   Satu koloni karang dapat memiliki banyak catatan observasi. Jika sebuah koloni dihapus, seluruh riwayat observasinya otomatis ikut terhapus (`ON DELETE CASCADE`).
2. **`users` (1) → `coral_observations` (N)**:
   Satu peneliti dapat mencatat banyak observasi untuk berbagai koloni. Relasi dijaga oleh foreign key `user_id -> users(id)`.
3. **Composite Unique Constraint `coral_observations_colony_date_unique`**:
   `UNIQUE (coral_colony_id, tanggal_observasi)` ditegakkan langsung di level database untuk menjamin satu koloni tidak dapat memiliki lebih dari satu catatan observasi pada tanggal yang sama meskipun terjadi *race condition*.
4. **Nullability**:
   Seluruh atribut inti (`coral_colony_id`, `user_id`, `tanggal_observasi`, `suhu_air_celsius`, `persentase_hidup`) bersifat `NOT NULL`. Hanya kolom `catatan` yang bersifat `NULLABLE`.
5. **Aturan Bisnis di Level Aplikasi**:
   Kuota maksimal 3 observasi per bulan kalender per koloni serta sinkronisasi otomatis `persentase_hidup` dan `status_kesehatan = Pemutihan/Bleaching` ketika `suhu_air_celsius > 30.0` ditegakkan pada lapisan controller dalam transaksi database.
