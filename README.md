<div align="center">

# 🎓 SIAKAD 3D — Penggajian Guru & Sistem Akademik Sekolah

**Satu aplikasi web untuk mengurus guru, gaji, kehadiran, siswa, nilai, hingga memantau kelas secara langsung dalam kampus 3D.**

Dibuat untuk **SD, SMP, SMA Terbuka** · PHP 8.2+ · MySQL/MariaDB · Tanpa framework, tanpa Composer

[![PHP](https://img.shields.io/badge/PHP-8.2%2B-777BB4?logo=php&logoColor=white)](#-pasang-di-komputer-sendiri)
[![MySQL](https://img.shields.io/badge/MySQL-5.7%2B%20%2F%20MariaDB%2010.4%2B-4479A1?logo=mysql&logoColor=white)](#-pasang-di-komputer-sendiri)
[![Three.js](https://img.shields.io/badge/Monitoring-3D%20Three.js-000000?logo=threedotjs&logoColor=white)](#-monitoring-kelas-3d)
[![Responsive](https://img.shields.io/badge/Tampilan-Desktop%20%26%20HP-0f766e)](#-tampilan-di-hp)

<img src="docs/screenshots/03-monitoring-3d.jpg" alt="Monitoring Kelas 3D" width="92%">

<sub>Kampus 3D yang hidup: guru check-in per jam pelajaran, siswa hadir muncul di bangkunya, istirahat siswa keluar ke halaman.</sub>

### 🔐 Ingin mencoba? Minta akun demo

Akun demo **tidak ditampilkan di sini**. Hubungi via WhatsApp untuk mendapatkan akun demo (Admin, Kepala Sekolah, Guru, dan Siswa):

## [📲 WhatsApp 0896-1270-0032](https://wa.me/6289612700032?text=Halo%2C%20saya%20ingin%20mencoba%20akun%20demo%20SIAKAD%203D)

</div>

---

## 📑 Daftar isi

[Kenapa aplikasi ini?](#-kenapa-aplikasi-ini) · [Monitoring Kelas 3D](#-monitoring-kelas-3d) · [Fitur lengkap](#-fitur-lengkap) · [PPDB Online](#-ppdb-online-penerimaan-siswa-baru) · [Website Sekolah](#-website-sekolah-halaman-publik) · [Galeri tampilan](#-galeri-tampilan) · [Peran pengguna](#-peran-pengguna) · [Pasang](#-pasang-di-komputer-sendiri) · [Windows](#-windows) · [Linux](#-linux-ubuntudebian-fedora-aapanel) · [macOS](#-macos) · [Setelah terpasang](#-setelah-terpasang-pengaturan-awal) · [Produksi](#-catatan-produksi) · [Pemecahan masalah](#-pemecahan-masalah)

---

## ✨ Kenapa aplikasi ini?

| | |
|---|---|
| 💰 **Gaji tanpa salah hitung** | Komponen tetap, persen, dan per JTM, potongan terlambat bertingkat, alur Draf → Disetujui Kepala Sekolah → Dibayar, slip bernomor yang terkunci setelah disetujui. 52 uji otomatis menjaga rumusnya. |
| 🧑‍🏫 **Presensi guru yang sulit dicurangi** | Wajah + lokasi GPS wajib. Di luar radius sekolah, ditolak. Foto bukti, skor kemiripan, jarak, dan akurasi GPS tersimpan untuk audit. |
| 📍 **Live tracking jam KBM** | Peta langsung posisi guru, jalur per hari, deteksi tempat diam, dan peringatan otomatis bila guru keluar radius saat jam mengajar. |
| 🏫 **Kampus 3D** | Pantau semua kelas sekaligus: siapa mengajar, siapa belum check-in, siapa guru pengganti, berapa siswa hadir. |
| 📚 **SIAKAD lengkap** | Dari tahun ajaran, kelas, jadwal tanpa bentrok, presensi barcode, nilai berbobot, sampai rapor cetak dan naik kelas. |
| 📱 **Nyaman di HP** | Guru dan siswa memakai menu tab bawah ala aplikasi. Tidak perlu memasang apa pun. |
| 🛡️ **Rapi dan aman** | Empat peran dengan hak akses ketat, audit log, sandi di-hash, paksa ganti sandi pertama, folder unggahan terlindungi. |

---

## 🏫 Monitoring Kelas 3D

Fitur andalan. Blok kelas dibuat **otomatis dari data kelas** (bukan denah asli) dan bergerak mengikuti **bel jadwal pelajaran**:

* **Jam pelajaran berlangsung:** guru muncul di kelas (oranye bila guru pengganti), siswa yang sudah presensi hari ini duduk di bangku sebagai avatar berseragam putih-merah.
* **Istirahat:** kelas kosong, guru kembali ke Ruang Guru, siswa bermain di halaman.
* **Waktu pulang:** kelas kosong, siswa tidak lagi tampil.
* Tombol **Buka atap**, **Tur otomatis**, **Reset kamera**, dan tombol **3D** di setiap kartu kelas untuk zoom ke kelas itu.
* Statistik langsung: kelas berlangsung, sudah check-in, belum check-in, guru pengganti, dan **siswa hadir**.

<table>
<tr><td width="50%" valign="top"><img src="docs/screenshots/04-3d-kelas-closeup.jpg" alt="Close-up kelas: guru dan siswa di bangku"><br><sub><b>Close-up kelas: guru dan siswa di bangku</b></sub></td><td width="50%" valign="top"><img src="docs/screenshots/05-3d-istirahat.jpg" alt="Istirahat: siswa ke halaman, guru ke Ruang Guru"><br><sub><b>Istirahat: siswa ke halaman, guru ke Ruang Guru</b></sub></td></tr>
<tr><td width="50%" valign="top"><img src="docs/screenshots/06-3d-pulang.jpg" alt="Waktu pulang: kelas kosong"><br><sub><b>Waktu pulang: kelas kosong</b></sub></td><td width="50%" valign="top"><img src="docs/screenshots/07-3d-mobile.jpg" alt="Tetap lancar di HP"><br><sub><b>Tetap lancar di HP</b></sub></td></tr>
</table>

Guru memotret suasana kelas lewat **Check-in Kelas** (kamera + lokasi wajib di area sekolah, harus sudah presensi masuk). Guru lain dapat check-in sebagai **guru pengganti**. Hanya Admin dan Kepala Sekolah yang dapat memantau (tidak ada halaman publik).

---

## 🧩 Fitur lengkap

### 👥 Kepegawaian
* **Data guru lengkap:** biodata, status kepegawaian, sertifikasi, rekening bank, riwayat pendidikan, SK, dan pelatihan.
* **Jabatan** (gaji awal + kenaikan per tahun) dan **paket tunjangan** (menikah/lajang, anak).
* **Dokumen guru:** unggah berkas (PDF/JPG/PNG), **pengingat dokumen/kontrak kedaluwarsa**.
* **Nonaktifkan tanpa menghapus** data, buat akun guru, reset sandi.
* Pencarian, filter, dan ekspor.

<table>
<tr><td width="50%" valign="top"><img src="docs/screenshots/10-data-guru.jpg" alt="Data Guru"><br><sub><b>Data Guru</b></sub></td><td width="50%" valign="top"><img src="docs/screenshots/11-profil-guru.jpg" alt="Profil guru lengkap"><br><sub><b>Profil guru lengkap</b></sub></td></tr>
<tr><td width="50%" valign="top"><img src="docs/screenshots/12-jabatan.jpg" alt="Jabatan"><br><sub><b>Jabatan</b></sub></td><td width="50%" valign="top"><img src="docs/screenshots/13-tunjangan.jpg" alt="Tunjangan"><br><sub><b>Tunjangan</b></sub></td></tr>
<tr><td width="50%" valign="top"><img src="docs/screenshots/14-dokumen-guru.jpg" alt="Dokumen guru & pengingat kedaluwarsa"><br><sub><b>Dokumen guru & pengingat kedaluwarsa</b></sub></td><td></td></tr>
</table>

### ✅ Kehadiran guru
* **Presensi harian** oleh admin, atau **mandiri dengan pengenalan wajah + lokasi** (model wajah berjalan di peramban, tanpa layanan luar).
* **Pendaftaran wajah** 3 sampel dengan persetujuan guru; reset hanya oleh admin.
* **Izin, sakit, cuti, dinas** dengan lampiran dan alur persetujuan.
* **Kalender libur** dan **rekap bulanan otomatis**, ekspor CSV.
* **Potongan keterlambatan bertingkat** yang terhubung langsung ke payroll.

<table>
<tr><td width="50%" valign="top"><img src="docs/screenshots/20-presensi-harian.jpg" alt="Presensi harian"><br><sub><b>Presensi harian</b></sub></td><td width="50%" valign="top"><img src="docs/screenshots/21-izin-cuti.jpg" alt="Izin / cuti / sakit"><br><sub><b>Izin / cuti / sakit</b></sub></td></tr>
<tr><td width="50%" valign="top"><img src="docs/screenshots/22-rekap-presensi.jpg" alt="Rekap bulanan"><br><sub><b>Rekap bulanan</b></sub></td><td width="50%" valign="top"><img src="docs/screenshots/23-pendaftaran-wajah.jpg" alt="Kelola data wajah"><br><sub><b>Kelola data wajah</b></sub></td></tr>
</table>

### 📍 Live tracking KBM
* **Peta live** posisi guru selama jam KBM (diperbarui otomatis).
* **Riwayat jalur** per hari dan **deteksi tempat diam** bernama zona (Ruang Guru, Lapangan, Kantin, dst.).
* **Zona lokasi** dibuat dengan klik di peta.
* **Peringatan keluar radius** di jam KBM: banner, getar, dan suara di HP guru + panel peringatan untuk admin.
* Data terputus dicatat apa adanya, tidak dianggap berada di sekolah.

<table>
<tr><td width="50%" valign="top"><img src="docs/screenshots/24-lacak-live.jpg" alt="Peta live guru"><br><sub><b>Peta live guru</b></sub></td><td width="50%" valign="top"><img src="docs/screenshots/25-lacak-riwayat.jpg" alt="Riwayat jalur & tempat diam"><br><sub><b>Riwayat jalur & tempat diam</b></sub></td></tr>
<tr><td width="50%" valign="top"><img src="docs/screenshots/26-lacak-zona.jpg" alt="Zona lokasi"><br><sub><b>Zona lokasi</b></sub></td><td width="50%" valign="top"><img src="docs/screenshots/28-pengaturan-lacak.jpg" alt="Pengaturan tracking"><br><sub><b>Pengaturan tracking</b></sub></td></tr>
</table>

### 🎥 Check-in kelas & monitoring
* Check-in per jam pelajaran dengan foto kelas, jarak, dan waktu keterlambatan.
* Guru pengganti, daftar kelas dengan pencarian dan filter status, foto bukti, dan statistik JP berlangsung.
* Atur jendela check-in, toleransi terlambat, dan zona di **Pengaturan › Check-in Kelas**.

<table>
<tr><td width="50%" valign="top"><img src="docs/screenshots/03-monitoring-3d.jpg" alt="Monitoring Kelas 3D"><br><sub><b>Monitoring Kelas 3D</b></sub></td><td width="50%" valign="top"><img src="docs/screenshots/27-pengaturan-checkin.jpg" alt="Pengaturan check-in kelas"><br><sub><b>Pengaturan check-in kelas</b></sub></td></tr>
</table>

### 💰 Penggajian
* **Proses gaji bulanan:** Draf → disetujui Kepala Sekolah → Dibayar.
* **Komponen gaji** tetap, persen, dan per JTM; **penyesuaian** bulanan (bonus, potongan).
* **Slip bernomor** yang tidak berubah setelah disetujui; cetak/simpan PDF.
* **Laporan gaji** untuk admin dan kepala sekolah, siap cetak.

<table>
<tr><td width="50%" valign="top"><img src="docs/screenshots/30-proses-gaji.jpg" alt="Proses gaji"><br><sub><b>Proses gaji</b></sub></td><td width="50%" valign="top"><img src="docs/screenshots/31-komponen-gaji.jpg" alt="Komponen gaji"><br><sub><b>Komponen gaji</b></sub></td></tr>
<tr><td width="50%" valign="top"><img src="docs/screenshots/32-penyesuaian.jpg" alt="Penyesuaian bulanan"><br><sub><b>Penyesuaian bulanan</b></sub></td><td width="50%" valign="top"><img src="docs/screenshots/33-laporan-gaji.jpg" alt="Laporan gaji"><br><sub><b>Laporan gaji</b></sub></td></tr>
<tr><td width="50%" valign="top"><img src="docs/screenshots/34-slip-gaji.jpg" alt="Slip gaji siap cetak"><br><sub><b>Slip gaji siap cetak</b></sub></td><td></td></tr>
</table>

### 📚 SIAKAD (akademik)
* **Tahun ajaran & semester**, kelas dan wali kelas, mata pelajaran.
* **Data siswa**: **ekspor Excel (.xlsx)**, **template impor** Excel/CSV (kelas langsung ditempatkan), **edit**, **hapus satu**, dan **hapus semua** dengan konfirmasi ketat; detail siswa, **mutasi** (dengan rekap & unduh Excel), dan **naik kelas / kelulusan** massal.
* **Penugasan mengajar** (JTM) dan **jadwal pelajaran dengan deteksi bentrok guru**.
* **Presensi siswa** manual atau **scan kartu barcode/QR** (scanner USB/Bluetooth atau kamera HP), plus **rekap per hari & per minggu** yang dapat diunduh sebagai Excel.
* **Kartu siswa** cetak per kelas, **akun siswa massal** dengan sandi sementara acak.
* **Tugas** dari guru (dengan lampiran), **nilai** dengan bobot yang dapat diatur, dan **rapor cetak**.
* **Kalender akademik** dan **laporan akademik**.

<table>
<tr><td width="50%" valign="top"><img src="docs/screenshots/40-tahun-ajaran.jpg" alt="Tahun ajaran"><br><sub><b>Tahun ajaran</b></sub></td><td width="50%" valign="top"><img src="docs/screenshots/41-kelas.jpg" alt="Kelas"><br><sub><b>Kelas</b></sub></td></tr>
<tr><td width="50%" valign="top"><img src="docs/screenshots/42-siswa.jpg" alt="Data siswa"><br><sub><b>Data siswa</b></sub></td><td width="50%" valign="top"><img src="docs/screenshots/43-detail-siswa.jpg" alt="Detail siswa"><br><sub><b>Detail siswa</b></sub></td></tr>
<tr><td width="50%" valign="top"><img src="docs/screenshots/44-mapel.jpg" alt="Mata pelajaran"><br><sub><b>Mata pelajaran</b></sub></td><td width="50%" valign="top"><img src="docs/screenshots/45-penugasan.jpg" alt="Penugasan mengajar"><br><sub><b>Penugasan mengajar</b></sub></td></tr>
<tr><td width="50%" valign="top"><img src="docs/screenshots/46-jadwal.jpg" alt="Jadwal tanpa bentrok"><br><sub><b>Jadwal tanpa bentrok</b></sub></td><td width="50%" valign="top"><img src="docs/screenshots/47-presensi-siswa.jpg" alt="Presensi siswa"><br><sub><b>Presensi siswa</b></sub></td></tr>
<tr><td width="50%" valign="top"><img src="docs/screenshots/48-scan-barcode.jpg" alt="Scan barcode siswa"><br><sub><b>Scan barcode siswa</b></sub></td><td width="50%" valign="top"><img src="docs/screenshots/49-kartu-siswa.jpg" alt="Kartu siswa QR + barcode"><br><sub><b>Kartu siswa QR + barcode</b></sub></td></tr>
<tr><td width="50%" valign="top"><img src="docs/screenshots/50-akun-siswa.jpg" alt="Akun siswa massal"><br><sub><b>Akun siswa massal</b></sub></td><td width="50%" valign="top"><img src="docs/screenshots/51-tugas.jpg" alt="Tugas"><br><sub><b>Tugas</b></sub></td></tr>
<tr><td width="50%" valign="top"><img src="docs/screenshots/52-nilai.jpg" alt="Nilai"><br><sub><b>Nilai</b></sub></td><td width="50%" valign="top"><img src="docs/screenshots/53-rapor.jpg" alt="Rapor"><br><sub><b>Rapor</b></sub></td></tr>
<tr><td width="50%" valign="top"><img src="docs/screenshots/54-rapor-cetak.jpg" alt="Rapor siap cetak"><br><sub><b>Rapor siap cetak</b></sub></td><td width="50%" valign="top"><img src="docs/screenshots/55-naik-kelas.jpg" alt="Naik kelas"><br><sub><b>Naik kelas</b></sub></td></tr>
<tr><td width="50%" valign="top"><img src="docs/screenshots/56-mutasi.jpg" alt="Mutasi siswa"><br><sub><b>Mutasi siswa</b></sub></td><td width="50%" valign="top"><img src="docs/screenshots/57-kalender.jpg" alt="Kalender"><br><sub><b>Kalender</b></sub></td></tr>
<tr><td width="50%" valign="top"><img src="docs/screenshots/58-laporan-akademik.jpg" alt="Laporan akademik"><br><sub><b>Laporan akademik</b></sub></td><td></td></tr>
</table>

### 🎓 PPDB Online (penerimaan siswa baru)
* **Landing page publik** di `/ppdb/` (hero, gelombang berjalan dengan hitung mundur, program & kuota, jalur, alur, syarat, biaya, FAQ) yang seluruh isinya diatur dari admin.
* **Pendaftaran mandiri**: orang tua membuat akun, lalu mengisi **6 tab**: Data Diri, Data Ayah, Data Ibu, Data Wali, Data Rapor, dan Data Dokumen (unggah PDF/JPG/PNG, maks. 3 MB), dengan **bar kelengkapan** dan **cetak bukti pendaftaran**.
* **Panel admin**: dashboard statistik, daftar pendaftar dengan filter dan **ekspor Excel**, verifikasi dokumen satu per satu, ubah status (Pending, Terverifikasi, Cadangan, Ditolak, Mundur) termasuk massal, dan **Terima & Jadikan Siswa** (otomatis membuat data siswa, kelas, dan mutasi "Masuk").
* **Pengaturan**: saklar buka/tutup, gelombang (tanggal & biaya), program/kelas (kuota), jalur, dan umumkan hasil seleksi.
* Aman: login pendaftar dengan pembatasan percobaan, CSRF, berkas di luar akses web, dan akun pendaftar terpisah dari akun guru/siswa.

### 🌐 Website Sekolah (halaman publik)
* **Halaman depan domain** untuk pengunjung yang belum login: hero, tombol **Portal Sekolah** (login SIAKAD) dan **PPDB**, angka **jumlah murid** dan **jumlah guru** yang otomatis mengikuti data SIAKAD, sambutan kepala sekolah, keunggulan, pengumuman, agenda, berita, ekstrakurikuler, prestasi, galeri, dan peta lokasi.
* **Halaman lengkap:** Profil Sekolah (sejarah, visi, misi, tujuan, nilai, struktur organisasi), Jumlah Murid (per tingkat dan kelas, laki-laki/perempuan), Guru & Staf (direktori dengan pencarian, hanya nama, jabatan, mata pelajaran), Sarana & Prasarana (jumlah unit dan kondisi), Berita, Pengumuman, Agenda, Galeri (lightbox), Ekstrakurikuler, Prestasi, Unduhan, dan Kontak (formulir pesan).
* **Admin mudah:** menu *Website Sekolah* untuk menulis berita, mengelola semua konten (terbit/draf, unggah gambar atau dokumen), membaca pesan pengunjung, dan mengatur identitas, profil, foto kepala sekolah, gambar latar, media sosial, serta peta.
* Aman: seluruh keluaran di-escape, unggahan divalidasi dan disimpan di luar akses web, formulir kontak memakai CSRF, kolom jebakan bot, dan batas 5 pesan per IP per jam. Direktori guru dapat dimatikan dan halaman depan dapat dikembalikan ke alur lama dari *Website › Pengaturan*.

### ⚙️ Sistem
* **Pengguna & hak akses**, **audit log** semua perubahan penting, dan **ganti sandi** (wajib saat login pertama).
* **Pengaturan sekolah:** identitas, nama kepala sekolah, jam kerja, tarif potongan, titik GPS dan radius, ambang wajah.
* **Logo & favicon** dapat diganti dari menu (tampil di menu, login, slip gaji, rapor, dan tab peramban).
* **Pemeliharaan:** status ekstensi PHP, migrasi database, dan izin folder.
* **Installer** (CLI maupun web) dan **migrasi database otomatis** yang aman dijalankan berulang.

<table>
<tr><td width="50%" valign="top"><img src="docs/screenshots/60-pengguna.jpg" alt="Manajemen pengguna"><br><sub><b>Manajemen pengguna</b></sub></td><td width="50%" valign="top"><img src="docs/screenshots/61-pengaturan.jpg" alt="Pengaturan sekolah"><br><sub><b>Pengaturan sekolah</b></sub></td></tr>
<tr><td width="50%" valign="top"><img src="docs/screenshots/62-logo-favicon.jpg" alt="Logo & favicon"><br><sub><b>Logo & favicon</b></sub></td><td width="50%" valign="top"><img src="docs/screenshots/63-audit-log.jpg" alt="Audit log"><br><sub><b>Audit log</b></sub></td></tr>
</table>

---

## 🖼️ Galeri tampilan

### Halaman masuk & dashboard

<table>
<tr><td width="50%" valign="top"><img src="docs/screenshots/01-login.jpg" alt="Halaman login"><br><sub><b>Halaman login</b></sub></td><td width="50%" valign="top"><img src="docs/screenshots/02-dashboard-admin.jpg" alt="Dashboard Admin: donat kehadiran, pelacakan langsung, ringkasan gaji"><br><sub><b>Dashboard Admin: donat kehadiran, pelacakan langsung, ringkasan gaji</b></sub></td></tr>
</table>

### 🎓 PPDB Online

<table>
<tr><td width="50%" valign="top"><img src="docs/screenshots/90-ppdb-landing.jpg" alt="Landing page PPDB"><br><sub><b>Landing page PPDB</b></sub></td><td width="50%" valign="top"><img src="docs/screenshots/91-ppdb-daftar.jpg" alt="Buat akun pendaftaran"><br><sub><b>Buat akun pendaftaran</b></sub></td></tr>
<tr><td width="50%" valign="top"><img src="docs/screenshots/92-ppdb-portal-diri.jpg" alt="Portal pendaftar: Data Diri"><br><sub><b>Portal pendaftar: Data Diri</b></sub></td><td width="50%" valign="top"><img src="docs/screenshots/93-ppdb-portal-dokumen.jpg" alt="Portal pendaftar: Data Dokumen"><br><sub><b>Portal pendaftar: Data Dokumen</b></sub></td></tr>
<tr><td width="50%" valign="top"><img src="docs/screenshots/94-ppdb-admin-dashboard.jpg" alt="Dashboard PPDB"><br><sub><b>Dashboard PPDB (admin)</b></sub></td><td width="50%" valign="top"><img src="docs/screenshots/95-ppdb-admin-pendaftar.jpg" alt="Data pendaftar"><br><sub><b>Data pendaftar</b></sub></td></tr>
<tr><td width="50%" valign="top"><img src="docs/screenshots/96-ppdb-admin-detail.jpg" alt="Detail pendaftar"><br><sub><b>Detail & keputusan</b></sub></td><td width="50%" valign="top"><img src="docs/screenshots/97-ppdb-admin-pengaturan.jpg" alt="Pengaturan PPDB"><br><sub><b>Pengaturan PPDB</b></sub></td></tr>
</table>

### 🌐 Website Sekolah

<table>
<tr><td width="50%" valign="top"><img src="docs/screenshots/98-web-beranda.jpg" alt="Beranda website sekolah"><br><sub><b>Beranda (tombol Portal Sekolah, PPDB, jumlah murid & guru)</b></sub></td><td width="50%" valign="top"><img src="docs/screenshots/99-web-beranda-hp.jpg" alt="Beranda di HP"><br><sub><b>Tampilan HP</b></sub></td></tr>
<tr><td width="50%" valign="top"><img src="docs/screenshots/100-web-profil.jpg" alt="Profil sekolah"><br><sub><b>Profil sekolah</b></sub></td><td width="50%" valign="top"><img src="docs/screenshots/101-web-murid.jpg" alt="Jumlah murid"><br><sub><b>Jumlah murid per tingkat dan kelas</b></sub></td></tr>
<tr><td width="50%" valign="top"><img src="docs/screenshots/102-web-sarpras.jpg" alt="Sarana dan prasarana"><br><sub><b>Sarana & prasarana</b></sub></td><td width="50%" valign="top"><img src="docs/screenshots/103-web-admin-dashboard.jpg" alt="Dashboard admin website"><br><sub><b>Dashboard admin website</b></sub></td></tr>
<tr><td width="50%" valign="top"><img src="docs/screenshots/104-web-admin-pengaturan.jpg" alt="Pengaturan website"><br><sub><b>Pengaturan website</b></sub></td><td></td></tr>
</table>

### 🧑‍💼 Kepala Sekolah
Dashboard ringkas dan **persetujuan gaji** satu tempat.

<table>
<tr><td width="50%" valign="top"><img src="docs/screenshots/70-kepsek-dashboard.jpg" alt="Dashboard Kepala Sekolah"><br><sub><b>Dashboard Kepala Sekolah</b></sub></td><td width="50%" valign="top"><img src="docs/screenshots/71-kepsek-persetujuan.jpg" alt="Persetujuan gaji & laporan"><br><sub><b>Persetujuan gaji & laporan</b></sub></td></tr>
</table>

### 📱 Tampilan di HP

**Guru** · beranda, presensi wajah+GPS, check-in kelas, pelacakan, wajah, slip, jadwal, izin, profil, nilai
<p align="center">
<img src="docs/screenshots/80-guru-beranda.jpg" alt="Beranda guru" width="19%"> 
<img src="docs/screenshots/81-guru-presensi.jpg" alt="Presensi wajah + GPS" width="19%"> 
<img src="docs/screenshots/82-guru-checkin.jpg" alt="Check-in kelas" width="19%"> 
<img src="docs/screenshots/83-guru-lacak.jpg" alt="Pelacakan KBM" width="19%"> 
<img src="docs/screenshots/84-guru-wajah.jpg" alt="Pendaftaran wajah" width="19%"> 
</p>
<p align="center">
<img src="docs/screenshots/85-guru-slip.jpg" alt="Slip gaji" width="19%"> 
<img src="docs/screenshots/86-guru-jadwal.jpg" alt="Jadwal mengajar" width="19%"> 
<img src="docs/screenshots/87-guru-izin.jpg" alt="Ajukan izin" width="19%"> 
<img src="docs/screenshots/88-guru-profil.jpg" alt="Profil saya" width="19%"> 
<img src="docs/screenshots/89-guru-nilai.jpg" alt="Input nilai" width="19%"> 
</p>

**Siswa** · nilai, tugas, kartu barcode, riwayat presensi
<p align="center">
<img src="docs/screenshots/90-siswa-beranda.jpg" alt="Beranda siswa" width="19%"> 
<img src="docs/screenshots/91-siswa-nilai.jpg" alt="Nilai" width="19%"> 
<img src="docs/screenshots/92-siswa-tugas.jpg" alt="Tugas" width="19%"> 
<img src="docs/screenshots/93-siswa-kartu.jpg" alt="Kartu barcode" width="19%"> 
<img src="docs/screenshots/94-siswa-presensi.jpg" alt="Presensi" width="19%"> 
</p>

**Admin di HP**
<p align="center">
<img src="docs/screenshots/95-admin-mobile.jpg" alt="Admin di HP" width="19%"> 
<img src="docs/screenshots/07-3d-mobile.jpg" alt="Monitoring 3D di HP" width="19%"> 
</p>

---

## 👤 Peran pengguna

| Peran | Yang bisa dilakukan |
|---|---|
| **Admin** | Seluruh modul: guru, presensi, payroll, SIAKAD, tracking, monitoring 3D, pengaturan, pengguna, audit, pemeliharaan. |
| **Kepala Sekolah** | Dashboard, menyetujui gaji, laporan, memantau monitoring 3D dan tracking. |
| **Guru** | Presensi wajah + GPS, check-in kelas, pelacakan KBM, slip gaji, jadwal, izin, profil, input nilai dan tugas. Hanya melihat data miliknya dan kelas/mapel yang diampunya. |
| **Siswa** | Nilai, tugas (dengan lampiran), riwayat presensi, kartu barcode/QR. Hanya melihat data miliknya. |

> 🔐 **Akun demo:** tidak dipublikasikan. Minta lewat [WhatsApp 0896-1270-0032](https://wa.me/6289612700032?text=Halo%2C%20saya%20ingin%20mencoba%20akun%20demo%20SIAKAD%203D).

---

## 🚀 Pasang di komputer sendiri

### Persyaratan
* **PHP 8.2+** dengan ekstensi `mysqli`, `mbstring`, `fileinfo`, `gd`
* **MySQL 5.7+** atau **MariaDB 10.4+**
* Web server Apache/Nginx (atau server bawaan PHP untuk uji coba). **Composer tidak diperlukan.**

### Ringkasan 4 langkah (semua sistem operasi)

```bash
# 1. Unduh kode
git clone https://github.com/sansanovela-ops/siakad3d.git
cd siakad3d

# 2. Siapkan konfigurasi, lalu isi DB_HOST, DB_USER, DB_PASS, DB_NAME
cp config/local.example.php config/local.php        # Windows (CMD): copy config\local.example.php config\local.php

# 3. Pasang database (membuat database bila belum ada + akun admin)
php install/install.php --demo                      # --demo = isi data contoh; hilangkan untuk database kosong

# 4. Jalankan
php -S localhost:8000
```

Buka **http://localhost:8000/** lalu login sebagai `admin`. Sandi admin dan sandi akun demo **ditampilkan sekali oleh installer** di terminal. Catat, lalu ganti sandi saat diminta.

Opsi installer:

| Perintah | Fungsi |
|---|---|
| `php install/install.php` | Database kosong, hanya membuat akun admin |
| `php install/install.php --demo` | Plus data contoh (guru, siswa, kelas, jadwal, presensi). Sandi demo diacak dan ditampilkan sekali |
| `--admin-password='SandiKuat#1'` | Tentukan sandi admin sendiri |
| `--demo-password='SandiDemo#1'` | Tentukan sandi akun demo sendiri |

Alternatif tanpa terminal: buka `http://alamat-anda/install/index.php` (otomatis terkunci begitu sudah ada akun pengguna).

> Skema database dipasang dan di-upgrade oleh **migrasi PHP** (`database/migrations.php`) yang aman dijalankan berulang. Tidak ada berkas `.sql` yang perlu diimpor.

---

### 🪟 Windows

**Cara A: XAMPP (paling mudah)**

1. Unduh dan pasang **XAMPP** (PHP 8.2 atau lebih baru) dari apachefriends.org. Buka **XAMPP Control Panel**, lalu **Start** untuk **Apache** dan **MySQL**.
2. Aktifkan ekstensi bila belum: buka `C:\xampp\php\php.ini`, pastikan baris `extension=gd`, `extension=mbstring`, `extension=mysqli`, `extension=fileinfo` tidak diawali tanda `;`, lalu restart Apache.
3. Unduh kode (tombol **Code › Download ZIP** di GitHub, atau `git clone`) dan ekstrak ke `C:\xampp\htdocs\siakad`.
4. Buka **Command Prompt** di folder tersebut:
   ```bat
   cd C:\xampp\htdocs\siakad
   copy config\local.example.php config\local.php
   notepad config\local.php
   ```
   Isi `DB_USER` (bawaan XAMPP: `root`), `DB_PASS` (bawaan: kosong), dan `DB_NAME` (mis. `gaji_guru`).
5. Pasang database:
   ```bat
   C:\xampp\php\php.exe install\install.php --demo
   ```
6. Buka **http://localhost/siakad/** di peramban.

**Cara B: server bawaan PHP:** pasang PHP 8.2 (php.net atau `winget install PHP.PHP.8.2`) dan MariaDB/MySQL, lalu jalankan 4 langkah ringkasan di atas dari Command Prompt/PowerShell.

---

### 🐧 Linux (Ubuntu/Debian, Fedora, aaPanel)

**Ubuntu / Debian + Apache**

```bash
sudo apt update
sudo apt install -y apache2 mariadb-server php php-mysql php-mbstring php-gd php-xml php-curl libapache2-mod-php git

# Buat database dan pengguna
sudo mysql -e "CREATE DATABASE gaji_guru CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'siakad'@'localhost' IDENTIFIED BY 'GantiSandiIni#1';
GRANT ALL ON gaji_guru.* TO 'siakad'@'localhost'; FLUSH PRIVILEGES;"

# Ambil kode
cd /var/www/html && sudo git clone https://github.com/sansanovela-ops/siakad3d.git siakad
cd siakad
sudo cp config/local.example.php config/local.php
sudo nano config/local.php            # isi DB_USER=siakad, DB_PASS, DB_NAME=gaji_guru

# Izin tulis hanya untuk folder unggahan
sudo mkdir -p storage && sudo chown -R www-data:www-data storage

# Pasang database
sudo -u www-data php install/install.php --demo
```

Buka **http://alamat-server/siakad/**. Untuk Nginx, arahkan `root` ke folder proyek dan gunakan `fastcgi_pass` ke PHP-FPM seperti biasa.

**Fedora / RHEL:** `sudo dnf install -y httpd mariadb-server php php-mysqlnd php-mbstring php-gd git`, lalu `sudo systemctl enable --now httpd mariadb`, dan ikuti langkah database serta konfigurasi di atas (pengguna web server: `apache`).

**aaPanel (panel hosting)**

1. Di aaPanel pasang **Apache/Nginx**, **MySQL/MariaDB**, dan **PHP 8.2+**. Di PHP › *Install extensions*, pastikan `fileinfo`, `mbstring`, `mysqli`, `gd` aktif.
2. **Website › Add site**, lalu unggah/ekstrak kode ke folder situs. Bisa juga di subfolder (mis. `/siakadsekolah`) atau di **subdomain** (root situs), karena `BASE_URL` terdeteksi otomatis dan aset JS dimuat lewat path relatif (aman di balik proxy/Cloudflare).
3. **Database › Add database**, catat nama, pengguna, dan sandi, lalu isi `config/local.php`.
4. Jalankan installer lewat **Terminal aaPanel**: `/www/server/php/82/bin/php install/install.php` (sesuaikan versi PHP), atau buka `/install/index.php` lewat peramban.
5. Aktifkan **SSL (Let's Encrypt)**: wajib agar kamera dan GPS berfungsi.

---

### 🍎 macOS

**Cara A: Homebrew (disarankan)**

```bash
# Pasang Homebrew bila belum: https://brew.sh
brew install php mysql git
brew services start mysql

# Buat database
mysql -uroot -e "CREATE DATABASE gaji_guru CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"

# Ambil kode dan konfigurasi
git clone https://github.com/sansanovela-ops/siakad3d.git
cd siakad3d
cp config/local.example.php config/local.php
nano config/local.php                 # DB_USER=root, DB_PASS= (kosong bila baru dipasang), DB_NAME=gaji_guru

# Pasang database dan jalankan
php install/install.php --demo
php -S localhost:8000
```

Buka **http://localhost:8000/**.

**Cara B: MAMP / XAMPP untuk macOS:** salin folder proyek ke `htdocs`, isi `config/local.php` (pada MAMP: pengguna `root`, sandi `root`, port `8889`, socket `/Applications/MAMP/tmp/mysql/mysql.sock`), lalu jalankan `/Applications/MAMP/bin/php/php8.2.x/bin/php install/install.php --demo` dan buka `http://localhost:8888/siakad/`.

---

## 🧭 Setelah terpasang: pengaturan awal

1. Login `admin` dan **ganti sandi**.
2. **Pengaturan:** isi identitas sekolah, nama kepala sekolah, jam masuk/hari kerja, tarif dan tingkatan potongan terlambat. Unggah **logo & favicon** di tab *Logo & Favicon*.
3. **Tahun Ajaran:** buat tahun ajaran dan dua semester, tandai aktif. Isi **Kalender** (hari libur).
4. **Jabatan** dan **Tunjangan**, lalu **Data Guru** dan akun guru.
5. **Kelas**, **Siswa** (atau impor Excel/CSV), **Mapel**, **Penugasan**, dan **Jadwal**.
6. **PPDB** (opsional): buka *PPDB › Pengaturan PPDB*, isi tahun ajaran, WhatsApp/email panitia, cek gelombang dan program, lalu bagikan alamat `https://domain-anda/ppdb/`.
7. **Website sekolah** (opsional): jalankan *Sistem › Pemeliharaan › Jalankan Pembaruan*, lalu buka *Website Sekolah › Pengaturan Website*. Isi NPSN, alamat, WhatsApp, foto kepala sekolah, media sosial dan kode peta, kemudian ganti teks contoh (sejarah, sambutan, visi/misi, sarana, ekstrakurikuler) dengan data sekolah Anda. Pengunjung yang belum login akan melihat website di alamat utama; tombol **Portal Sekolah** menuju `/auth/login.php`. Untuk kembali ke halaman login langsung, matikan *Jadikan website sebagai halaman depan*.

### Presensi wajah, lokasi, dan barcode (wajib dibaca)

1. **HTTPS wajib** untuk kamera dan GPS peramban (`localhost` dikecualikan). Tanpa HTTPS tombol kamera/lokasi tidak berfungsi.
2. **Titik lokasi sekolah:** Pengaturan › Kehadiran Guru, isi latitude/longitude (atau tekan "Pakai lokasi saya saat ini" saat di sekolah), radius (bawaan 150 m), dan akurasi GPS maksimal. **Selama titik sekolah kosong, presensi mandiri guru ditolak.**
3. **Daftarkan wajah guru:** guru membuka *Wajah Saya* (3 sampel, dengan persetujuan), atau admin lewat *Kehadiran Guru › Kelola Wajah*.
4. **Akun & kartu siswa:** Akademik › *Akun Siswa* (buat massal) dan *Kartu Siswa* (cetak QR + barcode per kelas). Siswa sudah harus ditempatkan di kelas pada tahun ajaran aktif.
5. **Scan presensi siswa:** Akademik › *Scan Barcode Siswa*. Scanner USB/Bluetooth cukup dicolok (mode keyboard); kamera HP memakai tab "Kamera HP".

### Live tracking guru

1. Pastikan titik dan radius sekolah sudah diisi dan HTTPS aktif.
2. **Pengaturan › Live Tracking KBM:** jam KBM, interval kirim (bawaan 30 dtk), toleransi di luar radius (60 dtk), batas "diam", batas "tidak ada data", dan masa simpan data (90 hari).
3. **Kehadiran Guru › Zona Lokasi:** tandai Ruang Guru, Lapangan, Kantin, dll. dengan klik di peta.
4. Alur guru: presensi masuk (wajah + lokasi) → *Pelacakan KBM* → **Mulai Pelacakan** (sekali). Berhenti otomatis saat presensi pulang atau jam KBM selesai.
5. **Batasan:** peramban hanya memberi lokasi selama halaman aplikasi terbuka dan layar aktif; bila terputus tercatat "data terputus". Beri tahu guru dan minta persetujuan sebelum fitur diaktifkan (data lokasi adalah data pribadi).

### Pengaturan Check-in Kelas & Monitoring 3D

Pengaturan › Check-in Kelas mengatur jendela waktu check-in dan toleransi terlambat. Tampilan 3D membutuhkan WebGL; bila tidak tersedia, daftar kelas tetap berfungsi.

---

## 🛡️ Catatan produksi

* `APP_ENV = production` (bawaan) dan isi `config/local.php` **tanpa meng-commit-nya** (sudah ada di `.gitignore`).
* Pindahkan `STORAGE_PATH` (unggahan) ke **luar document root**; beri izin tulis hanya ke folder itu.
* Gunakan **HTTPS** dan jadwalkan cadangan harian:
  ```bash
  mysqldump --single-transaction gaji_guru | gzip > gaji_guru_$(date +%F).sql.gz
  ```
* Setelah memperbarui kode, jalankan `php install/install.php` lagi (atau Admin › **Pemeliharaan**) untuk menerapkan migrasi.
* Upgrade dari versi lama: **cadangkan database dulu**, arahkan `DB_NAME` ke database lama, lalu jalankan installer.
* Hapus folder `install/` di server publik bila sudah selesai.
* Jangan memakai data demo di produksi.

## 🛠️ Pemecahan masalah

| Gejala | Penyebab / solusi |
|---|---|
| "Koneksi database gagal" | Periksa `config/local.php` dan pastikan MySQL berjalan. |
| Halaman putih / galat 500 | Set `APP_ENV` ke `development` sementara, atau lihat log galat PHP. |
| Kamera/lokasi tidak muncul | Situs belum HTTPS, izin kamera/lokasi ditolak, atau perangkat tanpa GPS. |
| "Titik lokasi sekolah belum diatur" | Isi latitude/longitude di Pengaturan › Kehadiran Guru. |
| Wajah selalu "tidak cocok" | Cahaya kurang; daftarkan ulang 3 sampel dengan cahaya baik atau longgarkan ambang (maks 0.60). |
| Pelacakan sering "tidak ada data" | Halaman aplikasi tertutup/layar terkunci, GPS atau internet mati, atau izin lokasi ditolak. |
| Peta kosong abu-abu | Perangkat tidak punya internet ke OpenStreetMap; lingkaran sekolah tetap tampil. |
| Scanner tidak mengisi kode | Pastikan kolom pada halaman Scan aktif dan scanner dalam mode keyboard (HID). |
| Unggahan gagal | Folder `storage/` harus dapat ditulis; maks. 3 MB; tipe PDF/JPG/PNG. |
| Cetak PDF | Tombol Cetak lalu pilih "Simpan sebagai PDF" di peramban. |
| Tampilan 3D kosong | Peramban tanpa WebGL; aktifkan akselerasi perangkat keras. |

---

## 🧪 Uji otomatis & pengembangan

```bash
php tests/PayrollEngineTest.php    # 52 uji rumus gaji
php tests/XlsxTest.php             # uji pembaca/penulis Excel
php tests/PpdbTest.php             # uji logika PPDB
php tests/WebTest.php              # uji fungsi website sekolah
```

Pustaka pengenalan wajah, QR, barcode, dan peta disertakan lokal di `assets/vendor/` (tanpa CDN), termasuk model wajah ±7 MB, jadi **pastikan folder `assets/` ikut terunggah**.

**Membangun ulang tampilan 3D** (hanya bila `assets/js/src/kampus3d.src.js` diubah):

```bash
npm i three esbuild
npx esbuild assets/js/src/kampus3d.src.js --bundle --minify --format=iife --target=es2019 --outfile=assets/js/kampus3d.js --legal-comments=none
```

Struktur: `config/ includes/ database/ install/ pages/ reports/ api/ assets/ tests/ docs/`. Analisis program, keputusan rancangan, dan batasan: **[docs/ANALISIS_PROGRAM.md](docs/ANALISIS_PROGRAM.md)**.

---

<div align="center">

### 💬 Tertarik memakai atau mencoba demo?

**[📲 Hubungi WhatsApp 0896-1270-0032](https://wa.me/6289612700032?text=Halo%2C%20saya%20ingin%20mencoba%20akun%20demo%20SIAKAD%203D)**

<sub>Dibuat untuk SD, SMP, SMA Terbuka</sub>

</div>
