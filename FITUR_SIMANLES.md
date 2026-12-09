# Daftar Fitur SIMANLES Berdasarkan Role Pengguna

Dokumen ini berisi ringkasan fitur **SIMANLES** (Sistem Informasi Manajemen Bimbingan Belajar) yang disusun per peran (*role*) untuk dijelaskan kepada calon pengguna.

---

## 1. Role Pusat (Super Admin / Pimpinan Yayasan)
Memiliki kendali penuh lintas seluruh cabang untuk memantau performa bisnis, keuangan, dan keamanan sistem.

- **Dashboard Eksekutif Lintas Cabang**
  - Memantau ringkasan seluruh cabang dalam satu layar (jumlah siswa aktif per jenjang TK/SD/SMP/SMA-SMK, kapasitas guru, kas masuk/keluar, dan grafik tren keuangan 6 bulan).
  - Beralih konteks tampilan antar cabang secara instan untuk inspeksi detail.
- **Manajemen Cabang & Tarif SPP**
  - Menambah, mengubah, serta mengaktifkan/menonaktifkan cabang.
  - Membuat akun Admin Cabang (username & password sesuai kebutuhan).
  - Mengatur standar tarif SPP per jenjang dan kelas secara terpusat.
- **Kontrol Operasional Cabang**
  - Mengaktifkan/menonaktifkan fitur *auto-rotate* QR presensi pada masing-masing cabang.
  - Mengakses seluruh fitur operasional cabang (Siswa, Guru, Jadwal, Presensi, SPP, Kas).
- **Audit Log & Keamanan Sistem**
  - Melihat riwayat aktivitas penting dan sensitif di sistem (penghapusan data siswa/guru, reset password akun, dan perubahan data kritikal).

---

## 2. Role Admin Cabang
Mengelola operasional harian satu cabang secara mandiri tanpa bisa mengakses atau mengubah data cabang lain.

- **Dashboard Cabang**
  - Memantau KPI cabang secara *real-time*: total siswa aktif, antrean siswa belum dapat guru, slot kuota guru, status presensi guru hari ini, serta ringkasan SPP & kas cabang.
  - Widget QR Presensi cepat langsung dari dashboard.
- **Manajemen Siswa**
  - Pendaftaran siswa baru, pembaruan data, ubah status aktif/nonaktif, dan hapus data (*soft delete*).
  - Import data siswa massal dari file Excel/CSV.
  - Kenaikan kelas massal sekaligus pembuatan akun portal orang tua secara otomatis.
- **Manajemen & Alokasi Guru**
  - Menambah, mengubah, menonaktifkan guru, serta import massal via Excel/CSV.
  - Reset password akun guru kembali ke tanggal lahir default.
  - Alokasi siswa ke guru (*assign*, *unassign*, *batch-assign*, dan *auto-assign*) dengan kontrol kapasitas maksimal 6 siswa per guru.
- **Jadwal Mengajar**
  - Menyusun, mengubah, dan menghapus jadwal mengajar dengan deteksi bentrok otomatis (termasuk bentrok lintas cabang).
  - Mencatat/memperbarui catatan belajar harian siswa.
- **Presensi Guru (Layar Kiosk QR & Manual)**
  - Menampilkan layar QR dinamis yang otomatis berganti untuk absensi datang dan pulang guru.
  - Memantau kehadiran guru secara *live* di hari berjalan serta riwayat absensi.
  - Input presensi manual (hadir, izin, sakit, alpa) dan melakukan validasi/override status kehadiran.
- **Keuangan & Tagihan SPP**
  - Generate tagihan SPP bulanan otomatis tanpa risiko duplikasi.
  - Deteksi otomatis tunggakan multi-bulan (contoh: `Nunggak 2 bulan (Oktober, November)`) dan pilihan bulan tagihan yang ingin dilunasi saat pembayaran.
  - Cetak slip kwitansi resmi dan pencatatan status pengiriman notifikasi WhatsApp ke wali murid.
- **Buku Kas Cabang**
  - Mencatat transaksi pemasukan dan pengeluaran operasional cabang serta melihat rekap laba/rugi cabang.

---

## 3. Role Guru
Fokus pada kegiatan mengajar, presensi mandiri, dan pelaporan perkembangan belajar siswa.

- **Presensi Mandiri via QR Scanner**
  - Melakukan scan QR dinamis cabang (atau memasukkan kode token 4 digit) dari HP untuk mencatat jam datang dan jam pulang mengajar secara cepat dan akurat.
- **Jadwal Mengajar & Daftar Siswa Bimbingan**
  - Melihat jadwal mengajar pribadi beserta daftar siswa aktif yang dibimbing.
- **Catatan Belajar Harian**
  - Mengisi materi pelajaran, capaian belajar (*Sangat Baik*, *Baik*, *Cukup*, *Perlu Pendampingan*, *Sakit*, *Izin*, *Tidak Masuk*), dan catatan perkembangan siswa setelah sesi belajar.
- **Profil & Keamanan Akun**
  - Memperbarui data profil pribadi dan mengganti password akun secara mandiri.

---

## 4. Role Orang Tua (Wali Murid)
Transparansi perkembangan belajar dan administrasi anak melalui portal khusus orang tua.

- **Dashboard Portal Orang Tua**
  - Melihat ringkasan profil anak, guru pembimbing, status kehadiran/sesi belajar terbaru, serta status tagihan SPP anak.
- **Riwayat Belajar & SPP**
  - Memantau riwayat catatan belajar harian dari guru dan riwayat pembayaran SPP anak dari bulan ke bulan.
