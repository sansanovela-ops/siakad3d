# Analisis Program Penggajian Guru dan Rancangan Pengembangan

Sekolah: SD Unggulan Muhammadiyah Kretek · Dokumen ini ditulis dari dua sudut pandang: pemrogram (kualitas kode, keamanan, data) dan manajemen pendidikan (apakah sistem mencerminkan cara sekolah benar-benar bekerja).

## 1. Ringkasan

Program awal adalah aplikasi PHP/MySQL kecil untuk menghitung gaji guru dari tiga tabel master (jabatan, tunjangan, guru) dan satu rekap kehadiran bulanan. Hitungannya benar untuk kasus sederhana, tetapi ia **hanya kalkulator gaji**: tidak ada administrasi kepegawaian, tidak ada presensi harian, tidak ada alur persetujuan, dan tidak ada administrasi akademik. Selain itu ada beberapa cacat serius pada keamanan dan integritas data (bagian 2).

Hasil pengembangan memakai ulang rumus gaji lama (perilaku bawaan sengaja dibuat identik dan diuji), lalu membangun di sekelilingnya:

| Lapisan | Sebelum | Sesudah |
|---|---|---|
| Kepegawaian | nama, jabatan, status kawin, anak | profil lengkap (NIK, NUPTK, rekening), riwayat pendidikan, SK, pelatihan, dokumen berkas, kontrak dan pengingat kedaluwarsa, nonaktif tanpa menghapus data |
| Kehadiran guru | input angka rekap manual | presensi harian (admin atau mandiri dengan batas IP/lokasi), izin/sakit/cuti/dinas dengan persetujuan, kalender libur, rekap otomatis, rekap terkunci setelah gaji disetujui |
| Payroll | hitung langsung, bisa ditimpa | draf, disetujui kepala sekolah, dibayar; slip bernomor, snapshot tidak berubah, komponen dan penyesuaian per bulan, peringatan |
| SIAKAD | tidak ada | tahun ajaran dan semester, kelas, siswa, mapel, penugasan mengajar (JTM), jadwal tanpa bentrok, presensi siswa, nilai, rapor, naik kelas dan kelulusan, mutasi, laporan |
| Keamanan | CSRF bisa dilewati, API terbuka | CSRF wajib, hak akses per peran, throttle login, ganti sandi wajib, unggahan aman, audit log |

## 2. Temuan pada program awal

Diurutkan menurut dampak.

**Kritis**

1. **Skema database tidak bisa diimpor.** `database.sql` dan `database_new.sql` gagal dengan ERROR 1064 pada kunci unik `YEAR(tgl_input)` (ekspresi tidak boleh dipakai di indeks biasa). Di atas itu ada enam berkas `*_migration.sql` yang saling menimpa tanpa urutan. Pemasangan baru praktis tidak mungkin tanpa memperbaiki SQL manual.
2. **Perlindungan CSRF dapat dilewati.** Validasi token hanya berjalan bila token dikirim; permintaan tanpa token lolos. Siapa pun yang membuat admin membuka halaman jahat dapat mengubah atau menghapus data.
3. **Penghapusan lewat GET.** Tautan `?hapus=…` menghapus data tanpa konfirmasi atau token; pemuat gambar atau tautan di surel sudah cukup memicu.
4. **Menghapus guru ikut menghapus slip gaji historis** (cascade). Bukti pembayaran hilang tanpa jejak.
5. **API tanpa autentikasi dan CORS terbuka (`*`)** pada endpoint grafik dan detail gaji. Data gaji seluruh guru dapat dibaca siapa saja yang tahu URL-nya.

**Tinggi**

6. Koneksi database memakai variabel global `$conn` yang diedit langsung di tiap halaman; kredensial tertanam dalam berkas yang ikut dikontrol versi.
7. Penanganan sandi lemah: akun contoh dengan sandi di dokumentasi (`admin123`), tidak ada paksaan ganti, tidak ada pembatasan percobaan masuk.
8. Tidak ada audit log: tidak diketahui siapa mengubah gaji atau kapan.
9. Rekap kehadiran dan gaji tidak terhubung: gaji bisa dihitung ulang dari rekap yang sudah diubah setelah dibayar. Tidak ada status (draf/disetujui/dibayar), tidak ada pemisahan tugas antara penyusun dan penyetuju.
10. Periode gaji hanya "tanggal input" tanpa bulan penggajian eksplisit, sehingga gaji bulan lalu yang diproses bulan ini sulit dibedakan dan dapat terhitung ganda.
11. Pencetakan PDF bergantung pada Dompdf (butuh Composer dan ekstensi); rapuh di hosting bersama.

**Menengah**

12. Rumus gaji tersebar di beberapa halaman (proses, detail, laporan, API) dengan variasi kecil, sehingga angka di layar berbeda dengan angka di slip.
13. Halaman mencampur HTML, SQL, dan logika; query dengan penggabungan string pada beberapa tempat.
14. Tunjangan terikat jabatan, padahal dalam praktik tunjangan istri/anak/beras mengikuti **status guru**, bukan jabatannya.
15. Tidak ada konsep tahun ajaran, kelas, atau jam mengajar sehingga honor per jam tatap muka tidak dapat dimodelkan.

## 3. Keputusan rancangan (sudut pandang manajemen sekolah)

- **Satu sumber kebenaran untuk gaji.** `includes/payroll_engine.php` adalah kelas murni tanpa database. Halaman proses, pratinjau, slip, dan API memakai kelas yang sama. 52 uji otomatis memastikan hasil identik dengan program lama pada pengaturan bawaan.
- **Perilaku lama sebagai bawaan.** Potongan keterlambatan bertingkat, BPJS 2%, infak 2%, tunjangan anak maksimal 2, tunjangan kehadiran tetap. Fitur baru (potongan alfa, tunjangan kehadiran bersyarat, komponen tambahan) **mati sampai diaktifkan** di Pengaturan, supaya nominal tidak berubah diam-diam di bulan pertama.
- **Pemisahan tugas.** Admin/tata usaha menyusun draf; **kepala sekolah menyetujui**; pembayaran dicatat setelahnya. Admin hanya boleh menyetujui jika pengaturan `admin_boleh_setujui` diaktifkan (untuk sekolah yang kepala sekolahnya tidak memakai sistem).
- **Slip adalah foto, bukan rumus.** Saat disetujui, seluruh angka dan rincian komponen disimpan di `penggajian` dan `penggajian_detail`. Mengubah gaji jabatan, tunjangan, atau tarif sesudahnya tidak mengubah slip lama. Menghapus atau menonaktifkan guru tidak menghapus slip.
- **Periode eksplisit.** Setiap slip punya bulan dan tahun penggajian, unik per guru per periode. Slip dari sistem lama ditandai `data_lama`.
- **Presensi menjadi sumber rekap.** Rekap bulanan dibangkitkan dari presensi harian; izin yang disetujui otomatis menjadi baris presensi. Hari kerja yang belum diisi tidak otomatis dihitung alfa (menghukum guru karena administrasi yang belum diisi adalah keputusan manajemen, bukan default sistem). Bulan yang gajinya sudah disetujui terkunci.
- **JTM sebagai dasar honor.** Penugasan mengajar (kelas, mapel, guru, jam per minggu) menghasilkan total JTM guru yang dapat dipakai komponen "Per JTM" di payroll.
- **Tunjangan pindah ke guru.** Paket tunjangan dipilih per guru, bukan per jabatan; migrasi memindahkan data lama.
- **Tidak menghapus, hanya menonaktifkan.** Guru, siswa (status Lulus/Pindah/Keluar), dan komponen memakai status; data historis tetap utuh.

## 4. Arsitektur

PHP prosedural 8.2+ dengan `mysqli`, tanpa kerangka kerja, agar mudah dipasang di hosting sekolah (XAMPP, cPanel). Tailwind, Alpine.js, dan FontAwesome dimuat lewat CDN.

```
config/        koneksi.php (default) dan local.php (rahasia, tidak di-commit)
includes/      db.php (helper query), functions.php (sesi, peran, CSRF), migrator.php,
               payroll_engine.php + payroll.php, attendance.php, siakad.php,
               ui.php (komponen halaman), crud.php (CRUD berbasis konfigurasi), upload.php,
               face.php (wajah & foto bukti), siswa.php (akun, barcode, kartu),
               lacak.php + lacak_view.php (live tracking KBM)
database/      migrations.php (langkah 001–009), seed_demo.php
install/       install.php (CLI dan web)
pages/         halaman per modul: sdm/, guru/, siakad/, kepala_sekolah/ (pengalih)
reports/       slip gaji (cetak)
api/           grafik dan detail gaji (wajib login)
tests/         PayrollEngineTest.php
```

**Migrator.** Satu berkas `migrations.php` berisi langkah 001–007 yang idempoten dan dicatat di tabel `schema_migrations`. Ia memasang database baru dan sekaligus meng-upgrade database versi 1 dan 2 (mengganti nama kolom, menambah kolom, memindahkan tunjangan ke guru, menandai slip lama). Menjalankannya berulang aman.

**Peran** (dari kolom `user.akses`): `admin`, `kepala_sekolah`, `guru`. Pemeriksaan dilakukan di server pada setiap halaman dan API lewat `requireRole`; menu hanyalah tampilan.

| Kemampuan | Admin | Kepala sekolah | Guru |
|---|---|---|---|
| Data guru, jabatan, tunjangan, komponen | ubah | lihat | profil sendiri |
| Presensi harian, rekap, izin | ubah | lihat dan setujui izin | presensi mandiri, ajukan izin |
| Susun draf, bayar | ya | bayar | tidak |
| Setujui gaji | hanya jika diizinkan | ya | tidak |
| Slip gaji | semua | semua | milik sendiri (hanya Disetujui/Dibayar) |
| Data siswa, kelas, penugasan, jadwal, naik kelas | ubah | lihat | tidak |
| Presensi siswa, catatan rapor | ubah | lihat | hanya kelas yang ia walikan |
| Nilai | ubah | lihat | hanya mapel yang ia ampu |
| Pengaturan, pengguna, audit | ya | audit/laporan | tidak |

## 5. Model data

Tabel inti lama dipertahankan (`user`, `jabatan`, `tunjangan`, `guru`, `rekap_kehadiran`, `penggajian`). Tabel baru:

- **Kepegawaian:** `guru_pendidikan`, `guru_riwayat_sk`, `guru_pelatihan`, `guru_dokumen`, `guru_komponen`.
- **Kehadiran:** `presensi_guru`, `pengajuan_izin`, `kalender_akademik`.
- **Payroll:** `komponen_gaji`, `penyesuaian_gaji`, `penggajian_detail`, kolom status/nomor slip pada `penggajian`.
- **SIAKAD:** `tahun_ajaran`, `semester`, `kelas`, `siswa`, `siswa_kelas`, `mapel`, `penugasan_mengajar`, `jadwal_pelajaran`, `presensi_siswa`, `nilai_siswa`, `rapor_catatan`, `mutasi_siswa`.
- **Sistem:** `pengaturan`, `audit_log`, `login_attempt`, `schema_migrations`.

Kunci unik penting: satu slip per guru per bulan, satu penugasan per kelas-mapel-semester, satu kelas per siswa per tahun ajaran, satu presensi per orang per tanggal.

## 6. Alur kerja bulanan yang disarankan

1. **Sepanjang bulan:** guru presensi mandiri atau admin mengisi presensi harian; guru mengajukan izin, kepala sekolah menyetujui (presensi terisi otomatis).
2. **Akhir bulan:** Rekap Kehadiran → Bangkitkan. Periksa hari yang belum terisi, koreksi manual bila perlu.
3. **Proses Gaji:** pilih periode → Simpan Draf. Baca peringatan (rekap kosong, gaji negatif, dst.). Tambahkan Penyesuaian bila ada (lembur, potongan koperasi).
4. **Kepala sekolah menyetujui;** nomor slip `SLIP/TAHUN/BULAN/NNNN` terbit dan rekap bulan itu terkunci.
5. **Bayar:** catat tanggal pembayaran. Guru melihat dan mencetak slipnya sendiri.
6. **Koreksi:** buka kembali (reopen) hanya dari status Disetujui; slip yang sudah Dibayar tidak dapat dibuka.

Alur tahun ajaran: Tahun Ajaran dan Semester → Kelas (wali) → Siswa dan penempatan → Penugasan mengajar → Jadwal → harian: presensi siswa → UTS/UAS: nilai → rapor → akhir tahun: Naik Kelas (kelas 6 menjadi Lulus dan tercatat di Mutasi).

## 7. Keamanan

- CSRF wajib pada semua POST; penghapusan dan perubahan status memakai POST.
- Kueri berparameter (`execute_query`); keluaran di-escape.
- Masuk dibatasi (percobaan gagal per akun dan per alamat), sesi diperkeras, ganti sandi wajib untuk akun baru atau yang direset, sandi disimpan dengan `password_hash`.
- Unggahan: tipe diperiksa dari isi berkas (bukan ekstensi), nama acak, maksimal 3 MB, disimpan di `storage/` dan dilayani lewat PHP setelah cek hak akses. Pada Apache, `.htaccess` menolak akses langsung; **untuk produksi, letakkan `STORAGE_PATH` di luar document root** lewat `config/local.php`.
- Audit log mencatat perubahan data penting (gaji, rekap, izin, nilai, naik kelas, pengaturan).
- Pesan galat produksi tidak membocorkan detail; detail masuk log server.

### Presensi wajah + lokasi, portal siswa, dan barcode (tambahan)

- **Guru — wajah + lokasi.** Peramban menghitung template wajah 128 angka (face-api, berjalan di perangkat); server menyimpan template (bukan hanya foto), membandingkan jarak Euclidean (ambang bawaan 0,50, dapat diatur), dan menyimpan foto bukti, skor, jarak ke sekolah, serta akurasi GPS. Server menolak presensi bila: di luar radius sekolah, akurasi GPS melebihi batas, titik sekolah belum diatur, wajah tidak cocok, token sekali-pakai kedaluwarsa, atau >8 percobaan gagal dalam 10 menit. Pendaftaran wajah awal 3 sampel oleh guru sendiri; mengganti/mereset hanya admin; ada persetujuan biometrik.
- **Siswa.** Role baru `Siswa` hanya dapat membuka halaman `pages/siswa/*`; `requireLogin()` menutup semua halaman lain secara bawaan sehingga halaman lama tidak perlu diaudit satu per satu. Akun massal (username = NIS, sandi acak sementara), siswa yang pindah/lulus otomatis keluar dari portal.
- **Barcode.** Kode kartu acak `S` + 8 karakter (tidak bisa ditebak dari NIS), ditampilkan sebagai QR dan Code128. Endpoint scan hanya untuk admin/guru (guru piket), menolak siswa non-aktif, tidak menimpa Sakit/Izin, mengganti Alfa → Hadir, dan menandai terlambat setelah batas jam siswa.
- **Tugas.** Guru membuat tugas per mapel-kelas dengan lampiran (PDF/JPG/PNG); lampiran hanya dapat dibuka siswa kelas terkait, guru pemilik, admin, dan kepala sekolah.

### Live tracking guru selama KBM (tambahan)

- **Alur.** Setelah presensi masuk, peramban guru mengirim titik (lat, lng, akurasi, waktu) tiap ±30 detik lewat `api/lacak_titik.php` (hanya role guru, CSRF, batas ukuran). Server memvalidasi, menyimpan di `lacak_lokasi`, dan menjalankan mesin keadaan di `lacak_status`. Pelacakan hanya sah bila guru berstatus Hadir, belum presensi pulang, dan belum melewati jam KBM selesai; di luar itu server menjawab `berhenti` dan klien berhenti merekam.
- **Tiga jenis kejadian** (`lacak_kejadian`): `diam` (bertahan ≥ 5 menit dalam radius 25 m; diberi nama zona terdekat dan, bila ada, jadwal mengajar pada saat itu, sehingga terlihat bila guru diam di kantin pada jam mengajarnya), `keluar` (di luar radius sekolah lebih lama dari toleransi 60 detik; hanya yang dimulai di jam KBM yang diperingatkan), dan `sinyal_hilang` (data terputus ≥ 3 menit).
- **Peringatan keluar radius** ada di dua tempat: di perangkat guru langsung (banner merah, getar, nada, notifikasi sistem bila diizinkan, judul tab, pengingat tiap menit sampai kembali), dan di server (kejadian tercatat dan muncul di panel peringatan halaman Live Tracking serta dashboard admin/kepala sekolah sampai ditandai dibaca).
- **Ketahanan data.** Titik yang belum terkirim (offline) ditahan di antrean dan dikirim ulang; jam HP yang salah dikoreksi memakai selisih dengan jam server; titik lama/duplikat dilewati; titik dengan akurasi buruk atau lompatan tak masuk akal (> ~200 km/jam) disimpan tetapi ditandai tidak valid dan tidak mengubah status.
- **Privasi.** Lokasi hanya direkam di jendela presensi masuk → pulang/akhir KBM; guru hanya melihat riwayatnya sendiri; admin/kepala sekolah melihat semua; data dihapus otomatis setelah masa simpan (bawaan 90 hari); ketentuan ditampilkan di halaman guru.

## 8. Pengujian yang dilakukan

Dijalankan pada MySQL 9.7 dan PHP 8.3:

- 52 uji otomatis mesin gaji (`php tests/PayrollEngineTest.php`), semuanya lulus.
- Penelusuran otomatis seluruh halaman sebagai admin, kepala sekolah, dan guru (sekitar 400 halaman per peran): tanpa galat, peringatan, atau notice PHP.
- Uji alur tulis: payroll dari draf sampai dibayar, admin ditolak menyetujui, slip tidak berubah saat master gaji berubah, slip dibayar tidak bisa dibuka lagi, guru hanya melihat slipnya sendiri, izin membuat dan membatalkan presensi, rekap manual dan penguncian periode, jadwal bentrok ditolak, nilai dan presensi dibatasi pada guru yang berhak, impor CSV siswa, naik kelas dan kelulusan (termasuk tinggal kelas dan proses ulang tanpa duplikasi), POST tanpa token ditolak, throttle login, ganti sandi wajib, unggah berkas (PHP berkedok PDF ditolak, pengunduh dibatasi).
- Upgrade dari database versi 1 dan versi 2 berhasil dan aplikasi berjalan di atasnya (4 slip lama ditandai `data_lama`).
- Fitur wajah/siswa: 28 uji API wajah & lokasi, 58 uji portal siswa (isolasi akses 32 halaman staf, scan, akun massal, lampiran tugas), serta uji di Chrome nyata dengan kamera dan GPS tiruan: face-api mendeteksi dan mendaftarkan wajah, presensi di luar sekolah ditolak, di sekolah berhasil; scan lewat input alat scanner dan lewat kamera yang membaca QR pada kartu berhasil.

- Live tracking: 51 uji API (diam, zona, keluar/kembali, titik duplikat, lompatan GPS, akurasi buruk, data terputus, jam HP salah, validasi masukan, akses per role, CRUD zona, berhenti saat pulang/KBM selesai/fitur mati, penghapusan data lama) dan 23 uji di Chrome nyata dengan GPS tiruan yang terus memancar (banner keluar radius di HP guru, pelacakan lanjut saat pindah halaman, tampilan live admin, offline lalu kirim ulang, berhenti saat dihentikan).

Bug yang ditemukan dan diperbaiki selama pengujian: format kolom `rupiah`/`date`/`bool` pada tabel master tertukar dengan fungsi PHP bernama sama; tabrakan ID dalam satu detik; `id_guru` tertimpa NULL pada rekap guru yang belum punya rekap.

### Check-in kelas dan Monitoring Kelas 3D (tambahan)

- **Check-in per JP.** Guru memotret suasana kelas (`api/checkin_kelas.php`). Server memeriksa: sudah presensi masuk hari ini (dapat dimatikan), lokasi dalam radius sekolah dengan akurasi GPS terbatas, JP sedang dalam jendela check-in (dibuka N menit sebelum mulai, sampai jam selesai), token sekali pakai, foto JPEG valid, dan belum ada check-in untuk kelas dan JP yang sama (kunci unik `tanggal + kelas + jam_ke`). Keterlambatan dihitung dari jam mulai setelah toleransi. Guru yang bukan pemilik jadwal tercatat sebagai **guru pengganti** (dapat dimatikan); guru terjadwal tetap tersimpan sehingga tampil "Menggantikan ...".
- **Foto** disimpan di `storage/checkin/` (tidak dapat dibuka langsung) dan dilayani `pages/sdm/checkin_foto.php`: admin dan kepala sekolah semua foto, guru hanya miliknya.
- **Monitoring.** `api/monitor_kelas.php` (hanya admin dan kepala sekolah, tanpa akses publik) memberi JP fokus (berlangsung, berikutnya, atau terakhir), statistik, status tiap kelas (mengajar, belum check-in, tanpa jadwal), dan guru yang hadir tetapi tidak sedang di kelas (ditampilkan di kantor). Halaman mengambil data ulang tiap 15 detik.
- **3D.** Blok kelas dibangun otomatis dari data kelas (maks. 10 kelas per gedung, dua lantai bila lebih dari 4), ditambah musala, kantor, pohon, dan pagar. Ini ilustrasi, bukan denah asli; posisi avatar guru menunjukkan status check-in, bukan lokasi GPS. Tombol: buka atap, tur otomatis, reset kamera, dan terbang ke kelas.
- **Belum ada:** pemutaran ulang riwayat (tahap berikutnya), denah sekolah yang sesuai kenyataan.
- Uji: 39 pemeriksaan API (syarat presensi, nonce, CSRF, geofence, akurasi, foto rusak, JP di luar jendela, duplikat, pengganti, hak akses foto, ringkasan monitor) dan render Chrome dengan WebGL.

## 9. Batasan dan saran lanjutan

Jujur tentang yang **belum** ada:

- **PPh 21** belum dihitung otomatis (kolom ada; isi lewat penyesuaian). Aturan TER dan PTKP sebaiknya diverifikasi bersama konsultan pajak sebelum diotomatisasi.
- **BPJS** dihitung sebagai persen tetap dari gaji pokok sesuai praktik lama, bukan tabel iuran resmi per program.
- **Rapor** mengikuti format nilai angka, predikat, dan catatan. Belum ada capaian pembelajaran per tujuan, projek P5, ekstrakurikuler, atau prestasi. Sesuaikan templat `rapor_cetak.php` dengan format yayasan.
- **Ekspor Dapodik/EMIS** belum ada; yang tersedia adalah ekspor CSV siswa dan laporan.
- **Pengenalan wajah dan GPS berjalan di peramban sehingga tidak kebal pemalsuan.** Orang yang paham teknis dapat memalsukan lokasi (aplikasi lokasi palsu/DevTools) atau mengirim template palsu. Lapisan yang ada: pembatasan akurasi GPS, token sekali-pakai, batas percobaan, foto bukti + jarak + skor tersimpan untuk ditinjau admin/kepala sekolah, serta batas IP opsional (jaringan WiFi sekolah). Tidak ada deteksi "kehidupan" (liveness): foto wajah yang diacungkan ke kamera mungkin lolos. Untuk kebutuhan ketat, kombinasikan dengan tinjauan foto rutin atau mesin sidik jari. Pengenalan wajah juga dapat kurang akurat pada cahaya buruk atau perubahan penampilan.
- **Live tracking hanya berjalan selama halaman aplikasi terbuka.** Web tidak dapat melacak lokasi di latar belakang atau mengirim push saat peramban tertutup (iOS menghentikan halaman di latar belakang). Konsekuensinya data guru bisa terputus walau ia sebenarnya di sekolah; sistem mencatatnya sebagai "data terputus", bukan sebagai pelanggaran. Untuk pelacakan latar belakang yang andal diperlukan aplikasi native (Android/iOS). GPS palsu tetap dapat mengecoh pelacakan web; pembatas akurasi dan deteksi lompatan hanya mengurangi, bukan menghilangkan, risikonya.
- Data lokasi guru adalah data pribadi: umumkan kebijakan, minta persetujuan, dan batasi akses.
- Data wajah adalah **data biometrik** (data pribadi spesifik menurut UU PDP): simpan seperlunya, batasi akses admin, minta persetujuan tertulis guru, dan hapus saat guru berhenti.
- Kartu barcode dapat dipinjamkan antar siswa (titip absen) atau difoto; untuk kontrol lebih ketat, scan dilakukan di gerbang dengan pengawasan guru piket.
- Portal siswa belum punya pengumpulan tugas online, portal orang tua, notifikasi surel/WhatsApp, atau multi-sekolah.
- PDF memakai cetak peramban (Ctrl+P, Simpan sebagai PDF); tata letak dioptimalkan untuk A4.
- Cadangan database tidak diotomatisasi; jadwalkan `mysqldump` harian di server.

Saran urutan berikutnya: (1) uji coba satu bulan paralel dengan perhitungan lama; (2) sesuaikan tarif dan tingkatan potongan di Pengaturan bersama bendahara; (3) isi kalender akademik untuk satu tahun; (4) pindahkan `storage/` ke luar document root; (5) baru kemudian pertimbangkan PPh 21 dan format rapor.

**Siswa pada Monitoring Kelas.** `monitor_kelas_data()` menambahkan per kelas `siswa{total,hadir,sakit,izin,alfa,nama[]}` dari `presensi_siswa` hari ini untuk siswa aktif di `siswa_kelas` tahun ajaran aktif (nama depan saja, dibatasi saat dirender 20 avatar). Ini mencerminkan presensi harian (kehadiran di sekolah), bukan pelacakan lokasi siswa per JP. Siswa Sakit/Izin/Alfa tidak digambar, hanya dihitung.

**Fase hari pada Monitoring Kelas.** `checkin_fase()` menentukan fase dari bel JP gabungan semua kelas hari itu: `sebelum`, `kbm`, `pergantian` (jeda < 10 menit), `istirahat` (jeda ≥ 10 menit), `pulang` (setelah JP terakhir), `tanpa_jadwal`. Per kelas, `siswa.lokasi` bernilai `kelas`, `halaman` (istirahat), atau `pulang` (fase pulang, atau JP terakhir kelas itu sudah lewat). Guru hanya dianggap di kelas pada fase `kbm` untuk JP yang berlangsung; di luar itu mereka tampil di Ruang Guru selama belum presensi pulang. Status kelas bertambah: `istirahat`, `jeda`, `selesai`.

### Logo dan favicon (tambahan)
`includes/branding.php` (helper `brand_*`) + `branding.php` (penyaji publik tanpa sesi). Pengaturan `logo_file`, `favicon_file`, `brand_ver` (kelompok `tampilan`) dibuat saat pertama kali menyimpan, tanpa migrasi. Validasi tipe dari isi berkas (finfo + getimagesize), dimensi 16–4000 px, re-encode PNG lewat GD bila tersedia (menghapus metadata), nama acak, path dibatasi regex `branding/[a-z0-9-]+.(png|jpg|webp|ico)`. Favicon turun-berjenjang: favicon unggahan → logo → ikon SVG berinisial.
