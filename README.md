# Sistem Penggajian Guru & SIAKAD — SD Unggulan Muhammadiyah Kretek

Aplikasi web untuk penggajian guru, administrasi kepegawaian, presensi guru, dan administrasi akademik (siswa, kelas, jadwal, nilai, rapor) sekolah dasar.

Analisis program lama, keputusan rancangan, dan batasan ada di **[docs/ANALISIS_PROGRAM.md](docs/ANALISIS_PROGRAM.md)**.

## Fitur

**Kepegawaian** — profil lengkap guru, riwayat pendidikan, SK, pelatihan, unggah dokumen, pengingat kontrak/dokumen kedaluwarsa, nonaktif tanpa menghapus data, pembuatan akun dan reset sandi.

**Kehadiran guru** — presensi harian oleh admin, atau **mandiri dengan pengenalan wajah + lokasi wajib** (di luar radius sekolah presensi ditolak; foto bukti, skor kemiripan, jarak, dan akurasi GPS tersimpan untuk audit), izin/sakit/cuti/dinas dengan persetujuan, kalender libur, rekap bulanan otomatis, ekspor CSV.

**Live tracking KBM** — setelah presensi masuk, lokasi guru direkam selama jam KBM: peta live untuk admin/kepala sekolah, riwayat jalur per hari, deteksi **tempat guru diam** (dengan nama zona: Ruang Guru, Lapangan, dst.), dan **peringatan saat guru keluar radius sekolah** di jam KBM (banner, getar, suara di HP guru + panel peringatan di halaman live). Data terputus dicatat apa adanya. Pelacakan hanya berjalan selama halaman aplikasi terbuka di peramban.

**Check-in kelas & Monitoring Kelas 3D** — pada setiap jam pelajaran (JP), guru memotret suasana kelas lewat `pages/guru/checkin_kelas.php` (kamera + lokasi wajib di area sekolah, harus sudah presensi masuk). Guru lain dapat check-in sebagai **guru pengganti** bila diizinkan. Admin dan Kepala Sekolah (login wajib, tidak ada halaman publik) memantau lewat `pages/sdm/monitoring_kelas.php`: kampus 3D (blok kelas dibuat otomatis dari data kelas, bukan denah asli) dengan tombol Buka atap, Tur otomatis, Reset kamera, tombol 3D per kelas, jam, statistik JP berlangsung, serta daftar kelas dengan pencarian, filter, dan foto check-in. **Siswa yang sudah presensi hari ini** (barcode maupun manual, status Hadir) tampil sebagai avatar berseragam putih-merah di bangku kelasnya (maksimal 20 avatar per kelas), dengan label `hadir/total` per kelas, ringkasan Sakit/Izin/Alfa pada kartu, dan total siswa hadir pada statistik. Catatan: ini presensi harian, bukan lokasi siswa per jam pelajaran. **Fase hari** mengikuti bel jadwal pelajaran: guru hanya tampak di kelas selama JP-nya berlangsung (selesai/berganti JP → kembali ke Ruang Guru); saat **istirahat** (jeda ≥ 10 menit antar JP) kelas kosong, guru di Ruang Guru dan siswa tampil di halaman; setelah JP terakhir kelas itu (**waktu pulang**) siswa tidak lagi tampil; jeda < 10 menit dianggap pergantian JP (siswa tetap di kelas). Pengaturan: Pengaturan › Check-in Kelas.

**Logo & favicon** — Pengaturan › Logo & Favicon (admin): unggah logo (PNG/JPG/WEBP ≤ 2 MB, diperkecil otomatis maks. 512 px) dan favicon (PNG/JPG/WEBP/ICO ≤ 512 KB, PNG diubah ke 128×128). Logo tampil di menu atas, panel menu HP, halaman login, slip gaji, dan rapor; tanpa unggahan dipakai inisial sekolah. Berkas disimpan di `storage/branding/` dan disajikan publik lewat `branding.php` (cache 1 hari, versi dalam URL).

**Payroll** — draf → disetujui kepala sekolah → dibayar; slip bernomor yang tidak berubah setelah disetujui; komponen gaji (tetap, persen, per JTM) dan penyesuaian bulanan; potongan keterlambatan bertingkat; laporan dan cetak slip.

**SIAKAD** — tahun ajaran/semester, kelas dan wali, data siswa (impor CSV), mapel, penugasan mengajar dan JTM, jadwal pelajaran dengan pengecekan bentrok guru, presensi siswa, nilai (bobot dapat diatur), rapor cetak, naik kelas/kelulusan, mutasi, laporan.

**Portal siswa** — akun siswa (username = NIS) untuk melihat nilai, tugas dari guru (dengan lampiran), riwayat presensi, dan kartu barcode/QR. Presensi siswa lewat **scan kartu** memakai alat barcode scanner USB/Bluetooth atau kamera HP guru; kartu dicetak per kelas.

**Peran** — Admin, Kepala Sekolah, Guru (guru hanya melihat data miliknya dan kelas/mapel yang diampunya), Siswa (hanya data miliknya).

## Pasang cepat

Syarat: PHP 8.2+ (ekstensi mysqli, mbstring, fileinfo, gd), MySQL 5.7+/MariaDB 10.4+.

```bash
cp config/local.example.php config/local.php   # isi kredensial database
php install/install.php --demo                 # tanpa --demo untuk database kosong
php -S localhost:8000                          # atau letakkan di htdocs XAMPP
```

Buka `http://localhost:8000/`. Panduan lengkap: [INSTALLATION_GUIDE.md](INSTALLATION_GUIDE.md). Akun: [LOGIN_INFO.md](LOGIN_INFO.md).

## Uji

```bash
php tests/PayrollEngineTest.php    # 52 uji rumus gaji
```

Kamera dan lokasi pada peramban **hanya berfungsi lewat HTTPS** (atau `localhost`). Pustaka pengenalan wajah, QR, dan barcode disertakan lokal di `assets/vendor/` (tanpa CDN), termasuk model wajah ±7 MB.

### Membangun ulang tampilan 3D (opsional)

`assets/js/kampus3d.js` adalah hasil bundel three.js dari `assets/js/src/kampus3d.src.js`. Hanya perlu dibangun ulang bila sumbernya diubah:

```bash
npm i three esbuild
npx esbuild assets/js/src/kampus3d.src.js --bundle --minify --format=iife --target=es2019 --outfile=assets/js/kampus3d.js --legal-comments=none
```

Tampilan 3D membutuhkan WebGL; bila tidak tersedia, daftar kelas tetap berfungsi.

## Struktur singkat

```
config/ includes/ database/ install/ pages/ reports/ api/ tests/ docs/
```

`database.sql` dan berkas `*_migration.sql` lama **tidak dipakai lagi** (gagal diimpor); skema dipasang dan di-upgrade oleh `install/install.php`.

## Catatan produksi

- Set `APP_ENV` ke `production` (bawaan) dan isi `config/local.php`; jangan commit berkas itu.
- Pindahkan `STORAGE_PATH` (unggahan) ke luar document root.
- Gunakan HTTPS dan jadwalkan cadangan database harian.
- Ganti semua sandi akun demo sebelum dipakai sungguhan.

## Tampilan (tema "Lembut Minimal")
- Menu atas dengan dropdown per kelompok (desktop), panel geser (HP), tab bawah untuk guru dan siswa. Struktur menu ada di `includes/menu.php`.
- Palet hijau Tailwind dipetakan ke teal lewat `tailwind.config` di `includes/header.php` dan `auth/login.php`; font Manrope; kartu `rounded-3xl`, tombol berbentuk pil.
- Dashboard admin/kepala sekolah: donat kehadiran, daftar pelacakan langsung, kartu gaji/izin/keluar radius (`includes/dashboard.php`).
