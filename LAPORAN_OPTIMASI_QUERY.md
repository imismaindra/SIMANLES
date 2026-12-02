# Laporan Optimasi Query SIMANLES (Skenario 1000+ User/Hari)

Tanggal: 2 Desember 2026  
Target Beban: 1.000+ pengguna aktif per hari (Admin Pusat, Pimpinan Cabang, Guru, Orang Tua, dan Layar Kiosk Presensi QR)

---

## 1. Ringkasan Eksekutif

Audit menyeluruh terhadap query database, pola akses relasi Eloquent, indeks skema PostgreSQL, dan polling frontend menemukan beberapa titik rawan yang berpotensi menyebabkan lonjakan CPU/koneksi database hingga downtime saat trafik mencapai 1.000+ user/hari:

1. **Full-Table Hydration di Dashboard Pusat (`AdminDashboardController::pusat`)**: Memuat seluruh baris `siswa`, `guru`, `transaksi`, `pembayaran_spp`, dan `absensi` ke memori PHP disertai N+1 query per guru dan per cabang.
2. **4N+1 Query di Konteks Cabang (`CabangContextService` & `AppServiceProvider`)**: Dieksekusi pada hampir seluruh halaman admin, bahkan dihitung ulang walaupun data sudah disiapkan controller.
3. **N+1 Accessor pada Model (`Guru` & `User`)**: Pemanggilan `jenjang_list`, `active_students_count`, dan `foto_url` di dalam loop Blade memicu puluhan query berulang per render halaman.
4. **Master Data Tanpa Cache (`TarifSpp::getRate` & `Setting::get`)**: Query berulang di dashboard, import, pendaftaran siswa, dan generate tagihan SPP bulanan.
5. **Polling Kiosk Presensi (`/presensi/live-data`) & Fungsi Tanggal Tidak Ramah Indeks**: Polling tiap 6 detik memakai `whereDate`/`whereYear`/`whereMonth` yang menghalangi pemanfaatan B-tree index pada PostgreSQL serta memicu query ekstra `latestScan`.
6. **Operasi Massal Row-by-Row (`SppService::generateMonthlyBilling` & `SiswaService::kenaikanKelasMassal`)**: Melakukan insert/update satu per satu dalam loop.

Semua bottleneck di atas telah dioptimasi dengan agregasi SQL, eager loading, per-request memoization, caching master data, batch write, serta penambahan 26 index baru pada 11 tabel.

---

## 2. Rincian Optimasi yang Dilakukan

### A. Penambahan Indeks Database
File: `database/migrations/2026_12_02_172801_add_performance_indexes_to_simanles_tables.php`

| Tabel | Indeks yang Ditambahkan | Tujuan Query |
|---|---|---|
| `users` | `idx_users_role_cabang` (`role`, `cabang_id`), `idx_users_no_pegawai` (`no_pegawai`) | Lookup pimpinan cabang & login NIP |
| `guru` | `idx_guru_user_id`, `idx_guru_is_active`, `idx_guru_email`, `idx_guru_no_pegawai`, `idx_guru_no_telp` | Filter guru aktif, resolusi profil, & login |
| `guru_cabang` | `idx_guru_cabang_cabang_id` (`cabang_id`) | Filter guru per cabang (`whereHas`/`withCount`) |
| `siswa` | `idx_siswa_cabang_status_del`, `idx_siswa_guru_status_del`, `idx_siswa_status_del`, `idx_siswa_parent_user`, `idx_siswa_no_telp_ortu` | KPI cabang, slot guru, & Portal Orang Tua |
| `pembayaran_spp` | `idx_spp_cabang_periode_status`, `idx_spp_cabang_status` | Daftar tagihan & rekap SPP per cabang/periode |
| `transaksi` | `idx_transaksi_cabang_tipe_tgl`, `idx_transaksi_tipe_tgl` | Rekap kas & grafik tren 6 bulan |
| `jadwal` | `idx_jadwal_cabang_hari`, `idx_jadwal_cabang_jam` | Jadwal cabang harian & summary presensi |
| `absensi` | `idx_absensi_cabang_tgl`, `idx_absensi_cabang_updated` | Polling live presensi & riwayat cabang |
| `qr_token` | `idx_qr_token_cabang_exp`, `idx_qr_token_exp` | Lookup token aktif & pembersihan token kedaluwarsa |
| `catatan_belajar` | `idx_catatan_guru_tgl` (`guru_id`, `tanggal`) | Catatan belajar harian guru |
| `audit_logs` | `idx_audit_logs_created`, `idx_audit_logs_role_created`, `idx_audit_logs_user_nama` | Pagination & statistik halaman audit |

---

### B. Eliminasi N+1 & Caching Master Data

- **`CabangContextService::getContext()` & `AppServiceProvider::boot()`** (`app/Services/CabangContextService.php`, `app/Providers/AppServiceProvider.php`)
  - Mengganti loop 4N+1 (`guru()->count()`, `Transaksi masuk`, `Transaksi keluar`, `User pimpinan` per cabang) menjadi 3 batch query (`withCount`, `GROUP BY cabang_id, tipe`, dan lookup pimpinan sekali).
  - Menambahkan memoization berbasis atribut `Request` agar pemanggilan berulang dalam satu HTTP request tidak mengeksekusi query ulang.
  - `AppServiceProvider` hanya memanggil `getContext()` bila variabel view belum tersedia.

- **Model `Guru`, `GuruJenjang`, dan `User`** (`app/Models/Guru.php`, `app/Models/GuruJenjang.php`, `app/Models/User.php`)
  - Menambahkan model relasi `GuruJenjang` sehingga `GuruController`, `JadwalController`, `AdminDashboardController`, dan `GuruService` dapat melakukan eager-load `guruJenjang`.
  - `getJenjangListAttribute()` membaca relasi yang sudah ter-load dan melakukan memoization per instance.
  - `getActiveStudentsCountAttribute()` memakai hasil `withCount` (`active_students_count`) atau relasi `siswa` yang sudah ter-load.
  - `User::resolveGuru()` dan `getFotoUrlAttribute()` pada `User` & `Guru` di-memoize per instance; template `resources/views/admin/jadwal/index.blade.php` dibersihkan dari pemanggilan ganda `$guru?->user?->foto_url`.

- **Caching `TarifSpp` & `Setting`** (`app/Models/TarifSpp.php`, `app/Models/Setting.php`, `app/Http/Controllers/PengaturanController.php`)
  - `TarifSpp::getRate()` dan `Setting::get()` membaca dari cache array sederhana (`Cache::remember` 1 jam, aman dengan `serializable_classes = false`).
  - Cache otomatis di-invalidate pada model event `saved`/`deleted` serta `TarifSpp::clearCache()` saat pembaruan tarif massal di `PengaturanController::updateTarif()`.

---

### C. Agregasi SQL, Range Tanggal Index-Friendly & Batch Processing

- **`AdminDashboardController`** (`app/Http/Controllers/AdminDashboardController.php`)
  - `index()`: Menggunakan `CabangContextService` (menghapus duplikasi 4N+1), menggabungkan 6 query hitung `Siswa` menjadi 1 query agregat kondisional, 2 query `Transaksi` menjadi 1 query, 3 query `PembayaranSpp` menjadi 1 query, serta menggabungkan 12 query tren kas 6 bulan menjadi 1 query via helper `fetchSixMonthCashflowTrend()`.
  - `pusat()`: Menghapus eager-load full table seluruh cabang; diganti 7 query agregat `GROUP BY` per cabang + 1 query tren 6 bulan konsolidasi.

- **`SiswaController`, `SppController`, `AuditController`, `OrtuPortalController`**
  - `SiswaController::index()`: 9 query statistik digabung menjadi 1 query agregat kondisional.
  - `SppController::index()`: 5 query statistik periode digabung menjadi 1 query agregat kondisional.
  - `AuditController::index()`: `totalLogs` & `todayLogs` digabung dalam 1 query range `created_at`.
  - `OrtuPortalController::index()`: Mengganti muatan seluruh catatan belajar menjadi query `GROUP BY capaian`.

- **`KasController`, `KasService`, `PresensiController`, `PresensiService`**
  - Mengganti `whereYear`/`whereMonth`/`whereDate` pada kolom `tanggal` menjadi range `>= start AND < next` agar PostgreSQL memanfaatkan B-tree index.
  - `KasService::getRekapLabaRugi()` memakai `GROUP BY tipe, kategori` di SQL; `KasController::index()` memakai `distinct()->pluck('kategori')`.
  - `PresensiService::getHariIniSummary()` mengganti hydration seluruh absensi hari ini dengan 1 query agregat SQL dan `distinct()->count('guru_id')` pada jadwal.
  - `PresensiController::liveData()` menghitung `latestScan` langsung dari koleksi `absensiHariIniModels` tanpa query ekstra.
  - `resources/views/admin/presensi/index.blade.php`: Menambahkan guard `if (document.hidden) return;` pada `pollLiveData()` agar tab yang tidak aktif tidak terus melakukan polling setiap 6 detik.

- **Batch Write & Auth**
  - `SppService::generateMonthlyBilling()`: Cek eksistensi sekaligus per periode + `chunk(500)` dan bulk `PembayaranSpp::insert()`.
  - `SiswaService::kenaikanKelasMassal()`: Bulk `update()` per tingkatan kelas (maksimal 13 query tanpa memuat model satu per satu).
  - `GuruService::autoAssign()`: Single `lockForUpdate` untuk hitung beban aktif seluruh guru cabang + batch `Siswa::whereIn(...)->update(...)` per guru terpilih.
  - `AuthController::resolveCandidateUsers()`: Short-circuit query fuzzy (NIP tanpa tanda hubung, local-part email, nomor HP, variasi nama) ketika kandidat exact match sudah ditemukan.

---

## 3. Hasil Pengujian & Formatting

- **Laravel Pint** (`php vendor/bin/pint --dirty --format agent`): **PASSED**.
- **Query Count & Optimization Tests** (`tests/Feature/QueryOptimizationTest.php`, driver `sqlite :memory:`): **5/5 passed (30 assertions)**:
  - Dashboard pusat <= 20 query; dashboard cabang <= 25 query.
  - Halaman `/guru` & `/jadwal` <= 15 query (tanpa N+1).
  - Endpoint `/presensi/live-data` <= 12 query dengan ringkasan & `latestScan` akurat.
  - `TarifSpp::getRate()` & `Setting::get()` 0 query saat cache hangat dan langsung ter-invalidate saat update.
  - Bulk billing 25 siswa <= 5 query dan idempoten.
- **Full PHPUnit Suite** (`DB_CONNECTION=sqlite DB_DATABASE=:memory: php vendor/bin/phpunit --testdox`): **61/62 passed (649 assertions)**.
  - 1 failure pre-existing pada SQLite di `PresensiQrLogicTest::test_qr_scan_records_attendance_and_validates_branch_membership` akibat perbedaan format cast `date` SQLite (`2026-12-02 00:00:00` vs ekspektasi string `2026-12-02`).

---

## 4. Langkah Deployment & Rekomendasi Infrastruktur

1. **Jalankan migrasi indeks di production**:
   ```bash
   php artisan migrate --force
   ```
2. **Konfigurasi Cache & Session untuk 1.000+ user/hari**:
   Saat ini `.env.example` dan `.env` lokal menggunakan `SESSION_DRIVER=database`, `CACHE_STORE=database`, dan `QUEUE_CONNECTION=database`. Untuk trafik tinggi disarankan memindahkan `SESSION_DRIVER=redis` dan `CACHE_STORE=redis` agar beban I/O database utama berkurang signifikan.
3. **Optimasi runtime PHP/Laravel di server**:
   ```bash
   php artisan config:cache
   php artisan route:cache
   php artisan view:cache
   ```
   Pastikan PHP OPcache aktif dan PostgreSQL memiliki connection pooling (mis. PgBouncer) jika worker PHP-FPM / Octane tinggi.
