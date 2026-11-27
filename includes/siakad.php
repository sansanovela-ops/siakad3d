<?php
/** Helper SIAKAD: tahun ajaran/semester aktif, nilai & predikat, lingkup akses guru. */
require_once __DIR__ . '/ui.php';

function ta_aktif(): ?array
{
    static $c = false;
    if ($c === false) {
        $c = db_one('SELECT * FROM tahun_ajaran WHERE aktif = 1 ORDER BY id_ta DESC LIMIT 1') ?: null;
    }
    return $c;
}

function semester_aktif(): ?array
{
    static $c = false;
    if ($c === false) {
        $c = db_one('SELECT s.*, t.nama AS ta_nama FROM semester s JOIN tahun_ajaran t ON t.id_ta = s.id_ta WHERE s.aktif = 1 ORDER BY s.id_semester DESC LIMIT 1') ?: null;
    }
    return $c;
}

/** Pilihan TA: id => nama. */
function opsi_ta(): array
{
    return array_column(db_all('SELECT id_ta, nama FROM tahun_ajaran ORDER BY nama DESC'), 'nama', 'id_ta');
}

function opsi_semester(): array
{
    $o = [];
    foreach (db_all('SELECT s.id_semester, s.nama, t.nama AS ta FROM semester s JOIN tahun_ajaran t ON t.id_ta = s.id_ta ORDER BY t.nama DESC, s.nama') as $r) {
        $o[$r['id_semester']] = $r['ta'] . ' ' . $r['nama'];
    }
    return $o;
}

function opsi_kelas(?int $idTa): array
{
    $o = [];
    foreach (db_all('SELECT id_kelas, nama_kelas FROM kelas WHERE id_ta = ? ORDER BY tingkat, nama_kelas', [$idTa ?? 0]) as $r) {
        $o[$r['id_kelas']] = $r['nama_kelas'];
    }
    return $o;
}

function opsi_mapel(): array
{
    return array_column(db_all('SELECT id_mapel, nama_mapel FROM mapel WHERE aktif = 1 ORDER BY urutan, nama_mapel'), 'nama_mapel', 'id_mapel');
}

function siakad_bobot(): array
{
    return [(float)setting('bobot_tugas', 30), (float)setting('bobot_uts', 30), (float)setting('bobot_uas', 40)];
}

/** Nilai akhir tertimbang. Komponen kosong dilewati dan bobot dinormalisasi; semua kosong -> null. */
function nilai_akhir($tugas, $uts, $uas): ?float
{
    [$bt, $bu, $bs] = siakad_bobot();
    $sum = 0.0;
    $w = 0.0;
    foreach ([[$tugas, $bt], [$uts, $bu], [$uas, $bs]] as [$v, $b]) {
        if ($v !== null && $v !== '') {
            $sum += (float)$v * $b;
            $w += $b;
        }
    }
    return $w > 0 ? round($sum / $w, 2) : null;
}

function predikat($nilai): string
{
    if ($nilai === null || $nilai === '') {
        return '';
    }
    $n = (float)$nilai;
    return $n >= (float)setting('batas_a', 90) ? 'A' : ($n >= (float)setting('batas_b', 80) ? 'B' : ($n >= (float)setting('batas_c', 70) ? 'C' : 'D'));
}

function predikat_ket(string $p): string
{
    return ['A' => 'Sangat Baik', 'B' => 'Baik', 'C' => 'Cukup', 'D' => 'Perlu Bimbingan'][$p] ?? '';
}

/** Kelas yang boleh diakses untuk presensi/rapor: admin/kepsek semua; guru hanya kelas yang ia wali-i. */
function kelas_boleh_edit_wali(int $idKelas): bool
{
    if (has_role('admin')) {
        return true;
    }
    return has_role('guru') && (bool)db_val('SELECT 1 FROM kelas WHERE id_kelas = ? AND id_wali = ?', [$idKelas, current_guru_id()]);
}

function kelas_boleh_lihat(int $idKelas): bool
{
    if (has_role('admin', 'kepala_sekolah')) {
        return true;
    }
    return has_role('guru') && (kelas_boleh_edit_wali($idKelas) || (bool)db_val('SELECT 1 FROM penugasan_mengajar WHERE id_kelas = ? AND id_guru = ?', [$idKelas, current_guru_id()]));
}

/** Slot jam pelajaran: [jam_ke => [mulai, selesai]]. */
function slot_jam(): array
{
    $s = json_decode((string)setting('slot_jam', ''), true);
    if (!is_array($s) || !$s) {
        $s = [];
        $t = strtotime('07:00');
        for ($i = 1; $i <= 10; $i++) {
            $s[$i] = [date('H:i', $t), date('H:i', $t + 35 * 60)];
            $t += 35 * 60;
            if ($i === 3 || $i === 6) {
                $t += 15 * 60; // istirahat
            }
        }
    }
    return $s;
}

/** Siswa aktif pada kelas (tahun ajaran kelas tsb). */
function siswa_kelas(int $idKelas): array
{
    return db_all("SELECT s.id_siswa, s.nis, s.nama_siswa, s.jenis_kelamin, sk.no_absen FROM siswa_kelas sk JOIN siswa s ON s.id_siswa = sk.id_siswa
        WHERE sk.id_kelas = ? AND s.status = 'Aktif' ORDER BY sk.no_absen IS NULL, sk.no_absen, s.nama_siswa", [$idKelas]);
}

function perlu_ta_aktif(): void
{
    if (!ta_aktif() || !semester_aktif()) {
        set_flash_message('warning', 'Atur Tahun Ajaran dan Semester aktif terlebih dahulu.');
        if (has_role('admin')) {
            redirect('pages/siakad/tahun_ajaran.php');
        }
        redirectToDashboard();
    }
}
