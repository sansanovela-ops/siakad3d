# Panduan Instalasi

## 1. Persyaratan
- PHP 8.2 atau lebih baru dengan ekstensi `mysqli`, `mbstring`, `fileinfo`, `gd`.
- MySQL 5.7+ atau MariaDB 10.4+ (diuji pada MySQL 9.7).
- Web server Apache/Nginx (XAMPP cukup) atau server bawaan PHP untuk uji coba. Composer **tidak diperlukan**.

## 2. Salin berkas
Letakkan folder proyek di document root, mis. `C:\xampp\htdocs\penggajian-guru`. Alamat dasar (`BASE_URL`) terdeteksi otomatis, jadi nama folder bebas.

## 3. Konfigurasi
```bash
cp config/local.example.php config/local.php
```
Isi `DB_HOST`, `DB_USER`, `DB_PASS`, `DB_NAME`. Opsional: `APP_ENV` (`development` menampilkan detail galat), `STORAGE_PATH` (folder unggahan; **sebaiknya di luar document root**).

Di XAMPP Windows, buka Command Prompt di folder proyek dan gunakan `C:\xampp\php\php.exe` sebagai pengganti `php`.

## 4. Pasang database
```bash
php install/install.php            # database kosong
php install/install.php --demo     # dengan data contoh (guru, siswa, kelas, jadwal, presensi)
php install/install.php --admin-password='SandiKuat#1'
```
Perintah ini membuat database bila belum ada, menjalankan migrasi 001–007, dan membuat akun admin. Aman dijalankan ulang. Alternatif tanpa terminal: buka `/install/index.php` (hanya bekerja bila belum ada akun pengguna).

### Upgrade dari versi lama
Cadangkan database lebih dulu (`mysqldump gaji_guru > cadangan.sql`), arahkan `DB_NAME` ke database lama, lalu jalankan `php install/install.php`. Skema versi 1 dan 2 dinaikkan otomatis; slip lama ditandai `data_lama` dan berstatus Disetujui.

Jangan impor `database.sql` atau `*_migration.sql` lama; berkas itu usang dan gagal diimpor.

## 5. Login pertama dan pengaturan awal
1. Login sebagai `admin`, ganti sandi.
2. **Pengaturan**: isi identitas sekolah, nama kepala sekolah, jam masuk/hari kerja, tarif dan tingkatan potongan terlambat.
3. **Tahun Ajaran**: buat tahun ajaran dan dua semester, tandai aktif. Isi **Kalender** (hari libur).
4. **Jabatan** dan **Tunjangan** (paket), lalu **Data Guru** dan akun guru.
5. **Kelas**, **Siswa** (atau impor CSV), **Mapel**, **Penugasan**, **Jadwal**.

### Fitur presensi wajah, lokasi, dan barcode (wajib dibaca)
1. **HTTPS wajib** untuk kamera dan GPS peramban (aaPanel: Website → SSL → Let's Encrypt). Tanpa HTTPS, tombol kamera/lokasi tidak berfungsi.
2. **Titik lokasi sekolah**: Pengaturan → Kehadiran Guru → isi latitude/longitude (atau tekan "Pakai lokasi saya saat ini" saat berada di sekolah), radius (bawaan 150 m), dan akurasi GPS maksimal. **Selama titik sekolah kosong, presensi mandiri guru ditolak.**
3. **Daftarkan wajah guru**: guru membuka *Wajah Saya* (3 sampel, dengan persetujuan), atau admin lewat *Kehadiran Guru → Kelola Wajah*. Reset hanya oleh admin.
4. **Akun & kartu siswa**: Akademik → *Akun Siswa* (buat massal, cetak sandi sementara) dan *Kartu Siswa* (cetak QR + barcode per kelas). Siswa sudah harus ditempatkan di kelas pada tahun ajaran aktif.
5. **Scan presensi siswa**: Akademik → *Scan Barcode Siswa*. Alat scanner USB/Bluetooth cukup dicolok (mode keyboard, biasanya diakhiri Enter); kamera HP memakai tab "Kamera HP". Batas jam masuk siswa diatur di Pengaturan.
6. Berkas foto bukti disimpan di `storage/presensi` dan `storage/wajah` (±30 KB per foto). Pastikan folder `storage/` dapat ditulis dan, bila ruang terbatas, hapus foto lama secara berkala.
7. Setelah menyalin kode baru, jalankan `php install/install.php` (migrasi 008 dan 009). Berkas `assets/vendor/` harus ikut terunggah (±8 MB, termasuk Leaflet untuk peta).

### Live tracking guru selama KBM
1. Pastikan titik & radius sekolah sudah diisi (lihat di atas) dan HTTPS aktif.
2. **Pengaturan → Live Tracking KBM**: jam KBM mulai/selesai (peringatan keluar radius hanya di dalam jendela ini; pelacakan berhenti setelah jam selesai), interval kirim (bawaan 30 dtk), toleransi di luar radius sebelum diperingatkan (60 dtk), batas "diam" (5 menit dalam radius 25 m), batas "tidak ada data" (3 menit), dan masa simpan data (90 hari; dihapus otomatis).
3. **Kehadiran Guru → Zona Lokasi** (admin): tambahkan nama tempat penting dengan mengklik peta (Ruang Guru, Lapangan, Kantin, Perpustakaan). Tanpa zona, tempat diam diberi label "Area sekolah"/"Di luar area sekolah".
4. Alur guru: presensi masuk (wajah + lokasi) → otomatis dibawa ke *Pelacakan KBM* → tekan **Mulai Pelacakan** (sekali) dan izinkan lokasi. Pelacakan lanjut walau guru berpindah menu. Berhenti otomatis saat presensi pulang atau jam KBM selesai.
5. Admin/kepala sekolah memantau di *Live Tracking* (peta, diperbarui tiap 15 detik, alarm suara opsional) dan *Riwayat Lokasi* (jalur, tempat diam, keluar radius, data terputus). Peringatan belum dibaca juga muncul di dashboard.
6. Peta memakai ubin OpenStreetMap, sehingga perangkat pengguna perlu internet (tanpa internet, lingkaran sekolah dan titik tetap tampil di latar kosong).
7. **Batasan:** peramban hanya memberi lokasi selama halaman aplikasi terbuka dan layar aktif (iPhone menghentikan halaman di latar belakang; Android dapat menghentikannya saat layar terkunci lama). Bila terputus, tercatat "data terputus" — bukan dianggap di sekolah. Untuk pelacakan latar belakang yang andal diperlukan aplikasi native. Beri tahu guru dan minta persetujuan sebelum fitur diaktifkan (data lokasi adalah data pribadi).

## 6. Produksi
- `APP_ENV` = `production`; HTTPS aktif; folder `storage/` tidak dapat diakses langsung.
- Izin tulis hanya pada folder `storage/` untuk pengguna web server.
- Jadwalkan cadangan harian: `mysqldump --single-transaction gaji_guru | gzip > gaji_guru_$(date +%F).sql.gz`.
- Setelah pembaruan kode, jalankan `php install/install.php` lagi untuk migrasi.

## 7. Pemecahan masalah
| Gejala | Penyebab/solusi |
|---|---|
| "Koneksi database gagal" | Periksa `config/local.php`; pastikan MySQL berjalan. |
| Halaman putih / galat 500 | Set `APP_ENV` ke `development` sementara, atau lihat log galat PHP. |
| Kamera/lokasi tidak muncul | Situs belum HTTPS, izin kamera/lokasi ditolak di peramban, atau perangkat tidak punya GPS. |
| "Titik lokasi sekolah belum diatur" | Isi latitude/longitude di Pengaturan → Kehadiran Guru. |
| Wajah selalu "tidak cocok" | Cahaya kurang/wajah miring; daftarkan ulang 3 sampel dengan cahaya baik, atau longgarkan ambang (maks 0.60) di Pengaturan. |
| Pelacakan guru sering "tidak ada data" | Halaman aplikasi tertutup/layar terkunci, GPS atau internet mati, atau izin lokasi ditolak. Minta guru membiarkan halaman terbuka dan mengizinkan lokasi "selalu/saat digunakan". |
| Peta kosong abu-abu | Perangkat tidak punya internet ke OpenStreetMap; lingkaran sekolah/titik tetap tampil. |
| Alat scanner tidak mengisi kode | Pastikan kolom pada halaman Scan aktif (kursor berkedip) dan scanner dalam mode keyboard (HID). |
| Unggahan gagal | Pastikan folder `storage/` dapat ditulis; ukuran maks. 3 MB; tipe PDF/JPG/PNG. |
| Cetak PDF | Gunakan tombol Cetak lalu pilih "Simpan sebagai PDF" di peramban. |
| Menu Pemeliharaan | Admin → Pemeliharaan menampilkan status ekstensi, migrasi, dan izin folder. |
