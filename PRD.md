# PRD: Log Observasi Lapangan Koloni Karang

## 1. Masalah
Pada aplikasi Coral Reef Restoration Tracker saat ini, tabel `coral_colonies` hanya menyimpan kondisi terakhir setiap koloni karang. Setiap kali peneliti memperbarui `persentase_hidup`, `status_kesehatan`, atau `catatan_observasi`, riwayat pengamatan sebelumnya langsung tertimpa. Akibatnya, tim konservasi tidak dapat melacak kronologi suhu air laut dan perkembangan kesehatan koloni dari waktu ke waktu, serta tidak ada mekanisme otomatis untuk menandai risiko pemutihan akibat stres termal maupun membatasi frekuensi penyelaman berlebih pada satu fragmen karang.

## 2. Penggunanya Siapa
- **Peneliti Terumbu Karang (User terautentikasi Sanctum)**: bertugas mencatat hasil pengamatan lapangan (tanggal observasi, suhu air dalam derajat Celsius, persentase jaringan hidup, dan catatan opsional) untuk setiap koloni karang serta memantau riwayat pengamatannya melalui dashboard web.

## 3. Out of Scope
- Pengeditan atau penghapusan entri log observasi yang sudah tercatat (riwayat bersifat *append-only* demi integritas audit lapangan).
- Unggah foto atau lampiran media bawah air pada log observasi.
- Notifikasi email/WhatsApp otomatis maupun grafik tren lintas koloni (dashboard Grafana sudah menangani metrik operasional).
- Hak akses multi-role (misalnya pemisahan admin vs peneliti tamu).

## 4. Acceptance Criteria
1. **Akses Tanpa Autentikasi Ditolak (`401`)**:
   Permintaan `GET` atau `POST` ke `/api/coral-colonies/{coralColony}/observations` tanpa Bearer token Sanctum yang valid harus ditolak dengan HTTP `401 Unauthorized`.
2. **Satu Koloni Maksimal Satu Observasi per Tanggal (`422` & DB Unique)**:
   Permintaan `POST /api/coral-colonies/{coralColony}/observations` dengan `tanggal_observasi` yang sudah pernah dicatat untuk koloni yang sama harus ditolak dengan HTTP `422 Unprocessable Entity` (error pada field `tanggal_observasi`) dan tidak menambah baris baru di tabel `coral_observations`.
3. **Aturan Bisnis — Kuota Maksimal 3 Observasi per Bulan Kalender per Koloni (`422`)**:
   Untuk mencegah gangguan penyelaman berlebih (*over-disturbance*) pada fragmen restorasi, satu koloni hanya boleh menerima maksimal 3 catatan observasi dalam satu bulan kalender yang sama (berdasarkan tahun dan bulan `tanggal_observasi`). Permintaan observasi ke-4 pada koloni dan bulan yang sama harus ditolak dengan HTTP `422 Unprocessable Entity` (error pada field `tanggal_observasi`).
4. **Aturan Bisnis — Sinkronisasi Kesehatan & Stres Termal Otomatis (`201`)**:
   Ketika observasi baru valid berhasil disimpan (`201 Created`), sistem secara atomik memperbarui `persentase_hidup` pada koloni induk sesuai nilai observasi terbaru. Jika `suhu_air_celsius > 30.0`, sistem otomatis mengubah `status_kesehatan` koloni induk menjadi `Pemutihan/Bleaching`; jika `suhu_air_celsius <= 30.0`, status kesehatan koloni induk tidak dipaksa berubah menjadi `Pemutihan/Bleaching`.
