# Plan Implementasi: Fitur Log Observasi Lapangan Koloni Karang

Dokumen ini memecah implementasi fitur **Log Observasi Lapangan Koloni Karang** menjadi 6 langkah terurut. Setiap langkah dapat diverifikasi selesai atau gagal secara mandiri dan dipetakan **1 langkah = 1 commit** pada riwayat Git.

## Langkah 1 — Spesifikasi PRD dan Rencana Kerja
- **Target File**: `PRD.md`, `plan.md`
- **Pekerjaan**: Menyusun PRD maksimal satu halaman berisi Masalah, Penggunanya siapa, Out of scope, dan 4 Acceptance Criteria yang dapat diuji gagal/lulus, serta menyusun rencana kerja 6 langkah ini sebelum menulis migrasi, kontrak API, tes, maupun kode fitur.
- **Verifikasi Mandiri**: `PRD.md` memuat 4 bagian wajib dan minimal 3 acceptance criteria (termasuk 2 aturan bisnis spesifik domain); `plan.md` memuat 6 langkah yang dapat diuji secara terpisah.

## Langkah 2 — Perancangan Data (ERD) dan Migrasi Database
- **Target File**: `erd.md`, `backend/database/migrations/2026_11_29_000001_create_coral_observations_table.php`
- **Pekerjaan**: Mendokumentasikan struktur tabel, kolom, tipe data, constraint, dan relasi (`coral_colonies` 1:N `coral_observations`, `users` 1:N `coral_observations`) pada `erd.md`, serta membuat file migrasi Laravel yang menegakkan foreign key (`coral_colony_id`, `user_id`), composite `UNIQUE(coral_colony_id, tanggal_observasi)`, `NOT NULL`, dan `nullable` pada kolom `catatan`.
- **Verifikasi Mandiri**: Menjalankan `php artisan migrate --force` pada SQLite in-memory/MySQL berhasil tanpa error dan seluruh constraint terdaftar pada skema tabel `coral_observations`.

## Langkah 3 — Kontrak API OpenAPI
- **Target File**: `openapi.yaml`
- **Pekerjaan**: Mendefinisikan kontrak OpenAPI 3.0.3 untuk endpoint `GET /api/coral-colonies/{coralColony}/observations` dan `POST /api/coral-colonies/{coralColony}/observations`, mencakup skema request, skema response sukses (`200`, `201`), serta skema error (`401`, `404`, `422`) lengkap dengan contoh payload.
- **Verifikasi Mandiri**: File `openapi.yaml` valid secara sintaksis YAML dan seluruh kode response (`200`, `201`, `401`, `404`, `422`) beserta field validasinya sesuai dengan `PRD.md` dan `erd.md`.

## Langkah 4 — Menulis Feature Test Terlebih Dahulu (Red Phase)
- **Target File**: `backend/tests/Feature/CoralObservationApiTest.php`
- **Pekerjaan**: Menulis pengujian otomatis untuk seluruh acceptance criteria (akses tanpa token `401`, duplikasi tanggal `422`, observasi ke-4 dalam satu bulan kalender ditolak `422`, sinkronisasi `persentase_hidup` dan pemutihan otomatis saat suhu > 30,0 °C, serta pembacaan daftar observasi `200` dan koloni tidak ditemukan `404`) sebelum kode model/controller/route dibuat.
- **Verifikasi Mandiri**: Menjalankan `php artisan test --filter=CoralObservationApiTest` menghasilkan status **FAIL (merah)** karena endpoint fitur belum diimplementasikan.

## Langkah 5 — Implementasi Backend Fitur Observasi (Green Phase)
- **Target File**: `backend/app/Models/CoralObservation.php`, `backend/app/Models/CoralColony.php`, `backend/app/Http/Controllers/Api/CoralObservationController.php`, `backend/routes/api.php`
- **Pekerjaan**: Membuat model `CoralObservation`, relasi `observations()` pada `CoralColony`, controller `CoralObservationController` (validasi input, pengecekan tanggal unik & kuota 3 observasi/bulan kalender, transaksi atomik untuk simpan observasi + sinkronisasi kesehatan/stres termal, serta structured logging ke `stdout`), dan mendaftarkan route di `backend/routes/api.php`.
- **Verifikasi Mandiri**: Menjalankan `php artisan test` tanpa mengubah satu baris pun pada `CoralObservationApiTest.php` menghasilkan status **PASS (hijau)** untuk seluruh test suite.

## Langkah 6 — Integrasi Frontend dan Verifikasi Docker Compose
- **Target File**: `frontend/src/components/CoralDashboard.vue`
- **Pekerjaan**: Menambahkan tombol "Log Observasi" pada tabel koloni di dashboard Vue serta modal riwayat & formulir tambah observasi yang terhubung ke endpoint `/api/coral-colonies/{id}/observations`, menampilkan error validasi `422` secara jelas, dan memperbarui status koloni di tabel setelah observasi tersimpan.
- **Verifikasi Mandiri**: `npm run build` pada `frontend/` sukses, seluruh stack berjalan melalui `docker compose up -d --build`, dan fitur dapat digunakan langsung melalui browser di `http://localhost:8080`.
