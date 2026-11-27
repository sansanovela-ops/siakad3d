# Informasi Login

## Pemasangan baru
Akun **admin** dibuat saat instalasi. Sandi ditampilkan sekali di layar (atau gunakan `--admin-password=...`). Saat login pertama, sistem **memaksa ganti sandi**.

Akun guru dan kepala sekolah dibuat admin dari **Data Guru → profil → Buat Akun**; sandi awal ditampilkan sekali dan wajib diganti.

## Data demo (`php install/install.php --demo`)
Hanya untuk mencoba; jangan dipakai di produksi.

| Username | Peran | Sandi |
|---|---|---|
| `admin` | Admin | yang ditampilkan saat instalasi |
| `kepsek` | Kepala Sekolah | `Demo#12345` |
| `guru1` … `guru10` | Guru (guru1–guru6 wali kelas 1–6) | `Demo#12345` |
| `26001`, `26002`, `26011`, `26012`, … | Siswa (2 akun contoh per kelas; username = NIS) | `Demo#12345` |

Untuk siswa nyata: admin membuat akun massal di **Akademik → Akun Siswa**; sandi sementara acak ditampilkan sekali untuk dicetak dan wajib diganti saat login pertama.

## Upgrade dari versi lama
Akun lama dipertahankan beserta sandinya. Sandi contoh lama (`admin123`, `admin2024`) **harus diganti**. Reset sandi: Data Guru → profil → Reset Password, atau menu Pengguna.

## Masalah masuk
- "Terlalu banyak percobaan": tunggu beberapa menit; percobaan dibatasi per akun dan per alamat IP.
- Lupa sandi admin terakhir: jalankan `php install/install.php` tidak mengubah akun; ubah langsung di database dengan hash dari `php -r 'echo password_hash("SandiBaru#1", PASSWORD_DEFAULT);'`.
