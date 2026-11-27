<?php
/**
 * Lapisan data penggajian: menyusun input PayrollEngine dari database, menyimpan
 * draft/snapshot, dan alur persetujuan. Rumus ada di PayrollEngine (tanpa DB).
 */
require_once __DIR__ . '/payroll_engine.php';
require_once __DIR__ . '/attendance.php';

/** Pengaturan payroll aktif (dibaca sekali per request). */
function payroll_pengaturan(): array
{
    static $c = null;
    if ($c === null) {
        $tiers = json_decode((string)setting('tier_terlambat', ''), true);
        $c = [
            'persen_bpjs' => (float)setting('persen_bpjs', 2),
            'persen_infak' => (float)setting('persen_infak', 2),
            'maks_anak' => (int)setting('maks_anak_tunjangan', 2),
            'kenaikan_default' => (float)setting('kenaikan_default', 50000),
            'mode_tunj_kehadiran' => (string)setting('mode_tunj_kehadiran', 'tetap'),
            'tunj_kehadiran_default' => (float)setting('tunj_kehadiran_default', 100000),
            'mode_potongan_alfa' => (string)setting('mode_potongan_alfa', 'nonaktif'),
            'potongan_alfa_nominal' => (float)setting('potongan_alfa_nominal', 0),
            'tier_terlambat' => is_array($tiers) && $tiers ? $tiers : PayrollEngine::TIER_DEFAULT,
        ];
    }
    return $c;
}

/** Total JTM (jam per minggu) guru pada semester yang mencakup akhir periode. */
function payroll_jtm(string $idGuru, string $akhirPeriode): int
{
    return (int)db_val(
        'SELECT COALESCE(SUM(pm.jam_per_minggu),0) FROM penugasan_mengajar pm JOIN semester s ON s.id_semester = pm.id_semester
         WHERE pm.id_guru = ? AND ? BETWEEN s.tgl_mulai AND s.tgl_selesai',
        [$idGuru, $akhirPeriode]
    );
}

/**
 * Hitung gaji satu guru untuk satu periode (belum disimpan).
 * @return array{guru:array, hasil:array, rekap:?array, peringatan:array}
 */
function payroll_hitung_guru(array $g, string $bulan, int $tahun): array
{
    $cfg = payroll_pengaturan();
    $awal = sprintf('%04d-%02d-01', $tahun, (int)$bulan);
    $akhir = date('Y-m-t', strtotime($awal));
    $masa = (new DateTime($g['tgl_masuk']))->diff(new DateTime($akhir));
    $masaTahun = $masa->invert ? 0 : $masa->y;

    $rekap = db_one('SELECT * FROM rekap_kehadiran WHERE id_guru = ? AND bulan = ? AND tahun = ?', [$g['id_guru'], $bulan, $tahun]);
    $warn = [];
    if (!$rekap) {
        $warn[] = 'Rekap kehadiran bulan ini belum ada (dianggap 0 keterlambatan & 0 alfa).';
    } elseif ((int)$rekap['belum_diisi'] > 0) {
        $warn[] = $rekap['belum_diisi'] . ' hari kerja belum terisi presensinya.';
    }
    $hariKerja = $rekap && (int)$rekap['hari_kerja'] > 0 ? (int)$rekap['hari_kerja'] : count(hari_kerja_bulan($bulan, $tahun));

    // Komponen tambahan yang berlaku pada periode
    $komp = [];
    foreach (db_all(
        'SELECT k.kode, k.nama, k.jenis, k.metode, COALESCE(gk.nilai_override, k.nilai) AS nilai
         FROM guru_komponen gk JOIN komponen_gaji k ON k.id = gk.id_komponen
         WHERE gk.id_guru = ? AND k.aktif = 1 AND (gk.berlaku_dari IS NULL OR gk.berlaku_dari <= ?) AND (gk.berlaku_sampai IS NULL OR gk.berlaku_sampai >= ?)
         ORDER BY k.urutan',
        [$g['id_guru'], $akhir, $awal]
    ) as $k) {
        $komp[] = $k;
    }
    $adj = db_all('SELECT jenis, nama, nominal, catatan FROM penyesuaian_gaji WHERE id_guru = ? AND bulan = ? AND tahun = ? ORDER BY id', [$g['id_guru'], $bulan, $tahun]);
    $jtm = payroll_jtm($g['id_guru'], $akhir);

    $hasil = PayrollEngine::hitung([
        'masa_kerja' => $masaTahun,
        'gaji_awal' => (float)($g['gaji_awal'] ?? 0),
        'kenaikan_pertahun' => (float)($g['kenaikan_pertahun'] ?? 0),
        'kenaikan_default' => $cfg['kenaikan_default'],
        'tunj_beras' => (float)($g['tunjangan_beras'] ?? 0),
        'tunj_kehadiran' => $g['tunjangan_kehadiran'] !== null ? (float)$g['tunjangan_kehadiran'] : $cfg['tunj_kehadiran_default'],
        'tunj_suami_istri' => (float)($g['tunjangan_suami_istri'] ?? 0),
        'tunj_anak_per_anak' => (float)($g['tunjangan_anak'] ?? 0),
        'status_kawin' => (string)$g['status_kawin'],
        'jml_anak' => (int)$g['jml_anak'],
        'maks_anak' => $cfg['maks_anak'],
        'terlambat' => (int)($rekap['jml_terlambat'] ?? 0),
        'alfa' => (int)($rekap['jml_alfa'] ?? 0),
        'hari_kerja' => $hariKerja,
        'persen_bpjs' => $cfg['persen_bpjs'],
        'persen_infak' => $cfg['persen_infak'],
        'mode_tunj_kehadiran' => $cfg['mode_tunj_kehadiran'],
        'mode_potongan_alfa' => $cfg['mode_potongan_alfa'],
        'potongan_alfa_nominal' => $cfg['potongan_alfa_nominal'],
        'tier_terlambat' => $cfg['tier_terlambat'],
        'komponen' => $komp,
        'jtm' => $jtm,
        'penyesuaian' => $adj,
    ]);
    if (!$g['id_jabatan']) {
        $warn[] = 'Guru belum memiliki jabatan (gaji pokok 0).';
    }
    if (!$g['id_tunjangan']) {
        $warn[] = 'Guru belum memiliki paket tunjangan.';
    }
    return ['guru' => $g, 'hasil' => $hasil, 'rekap' => $rekap, 'hari_kerja' => $hariKerja, 'peringatan' => array_merge($warn, $hasil['peringatan'])];
}

/** Guru aktif beserta master gaji, untuk periode tertentu. */
function payroll_daftar_guru(string $bulan, int $tahun): array
{
    $akhir = date('Y-m-t', strtotime(sprintf('%04d-%02d-01', $tahun, (int)$bulan)));
    return db_all(
        "SELECT g.*, j.gaji_awal, j.kenaikan_pertahun, j.nama_jabatan,
                t.tunjangan_beras, t.tunjangan_kehadiran, t.tunjangan_suami_istri, t.tunjangan_anak
         FROM guru g LEFT JOIN jabatan j ON j.id_jabatan = g.id_jabatan LEFT JOIN tunjangan t ON t.id_tunjangan = g.id_tunjangan
         WHERE g.status_aktif = 'Aktif' AND g.tgl_masuk <= ? ORDER BY g.nama_guru",
        [$akhir]
    );
}

function payroll_guru_satu(string $idGuru, string $bulan, int $tahun): ?array
{
    foreach (payroll_daftar_guru($bulan, $tahun) as $g) {
        if ($g['id_guru'] === $idGuru) {
            return $g;
        }
    }
    return null;
}

/** Simpan (insert/update) draft + rincian. Mengembalikan 'baru' | 'diperbarui' | 'terkunci'. */
function payroll_simpan_draft(array $hitung, string $bulan, int $tahun): string
{
    $g = $hitung['guru'];
    $h = $hitung['hasil'];
    $ex = db_one('SELECT id_penggajian, status FROM penggajian WHERE id_guru = ? AND bulan_penggajian = ? AND tahun_penggajian = ?', [$g['id_guru'], $bulan, $tahun]);
    if ($ex && $ex['status'] !== 'Draft') {
        return 'terkunci';
    }
    $vals = [
        $h['masa_kerja'], $h['gaji_pokok'], $h['potongan_bpjs'], $h['infak'], $h['potongan_terlambat'], $h['potongan_bpjs_persen'], $h['infak_persen'],
        $h['gaji_kotor'], $h['total_potongan'], $h['gaji_bersih'], $h['tunjangan_beras'], $h['tunjangan_kehadiran'], $h['tunjangan_suami_istri'], $h['tunjangan_anak'],
        $h['pendapatan_lain'], $h['potongan_alfa'], $h['potongan_lain'], $h['pph21'],
        (int)($hitung['rekap']['jml_terlambat'] ?? 0), (int)($hitung['rekap']['jml_alfa'] ?? 0), $hitung['hari_kerja'],
    ];
    return db_tx(function () use ($g, $h, $ex, $vals, $bulan, $tahun) {
        if ($ex) {
            $id = $ex['id_penggajian'];
            db_exec('UPDATE penggajian SET masa_kerja=?, gaji_pokok=?, potongan_bpjs=?, infak=?, potongan_terlambat=?, potongan_bpjs_persen=?, infak_persen=?,
                gaji_kotor=?, total_potongan=?, gaji_bersih=?, tunjangan_beras=?, tunjangan_kehadiran=?, tunjangan_suami_istri=?, tunjangan_anak=?,
                pendapatan_lain=?, potongan_alfa=?, potongan_lain=?, pph21=?, jml_terlambat=?, jml_alfa=?, hari_kerja=?, tgl_input=CURDATE(), dibuat_oleh=? WHERE id_penggajian=?',
                [...$vals, current_user_id(), $id]);
            db_exec('DELETE FROM penggajian_detail WHERE id_penggajian = ?', [$id]);
            $hasil = 'diperbarui';
        } else {
            $id = new_id('PG', 3) . substr($g['id_guru'], -4);
            db_exec('INSERT INTO penggajian (masa_kerja, gaji_pokok, potongan_bpjs, infak, potongan_terlambat, potongan_bpjs_persen, infak_persen,
                gaji_kotor, total_potongan, gaji_bersih, tunjangan_beras, tunjangan_kehadiran, tunjangan_suami_istri, tunjangan_anak,
                pendapatan_lain, potongan_alfa, potongan_lain, pph21, jml_terlambat, jml_alfa, hari_kerja, id_penggajian, id_guru, bulan_penggajian, tahun_penggajian, tgl_input, dibuat_oleh, status)
                VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,CURDATE(),?,\'Draft\')',
                [...$vals, $id, $g['id_guru'], $bulan, $tahun, current_user_id()]);
            $hasil = 'baru';
        }
        foreach ($h['detail'] as $d) {
            db_exec('INSERT INTO penggajian_detail (id_penggajian, kode, nama, jenis, nominal, keterangan, urutan) VALUES (?,?,?,?,?,?,?)',
                [$id, $d['kode'], $d['nama'], $d['jenis'], $d['nominal'], $d['keterangan'] ?: null, $d['urutan']]);
        }
        return $hasil;
    });
}

function payroll_boleh_setujui(): bool
{
    return has_role('kepala_sekolah') || (has_role('admin') && setting('admin_boleh_setujui', '0') === '1');
}

/** Nomor slip berurutan per periode: SLIP/2026/11/0007. */
function payroll_nomor_slip(string $bulan, int $tahun): string
{
    $n = (int)db_val("SELECT COUNT(*) FROM penggajian WHERE bulan_penggajian = ? AND tahun_penggajian = ? AND no_slip IS NOT NULL", [$bulan, $tahun]);
    do {
        $n++;
        $no = sprintf('SLIP/%d/%s/%04d', $tahun, $bulan, $n);
    } while ((int)db_val('SELECT COUNT(*) FROM penggajian WHERE no_slip = ?', [$no]) > 0);
    return $no;
}

/** @return int jumlah yang disetujui */
function payroll_setujui(array $ids): int
{
    $n = 0;
    foreach ($ids as $id) {
        $p = db_one("SELECT id_penggajian, bulan_penggajian, tahun_penggajian FROM penggajian WHERE id_penggajian = ? AND status = 'Draft'", [$id]);
        if (!$p) {
            continue;
        }
        db_exec("UPDATE penggajian SET status='Disetujui', no_slip=COALESCE(no_slip, ?), disetujui_oleh=?, tgl_disetujui=NOW() WHERE id_penggajian=? AND status='Draft'",
            [payroll_nomor_slip($p['bulan_penggajian'], (int)$p['tahun_penggajian']), current_user_id(), $id]);
        $n++;
    }
    return $n;
}

function payroll_bayar(array $ids, string $tgl): int
{
    $n = 0;
    foreach ($ids as $id) {
        $n += db_exec("UPDATE penggajian SET status='Dibayar', tgl_bayar=? WHERE id_penggajian=? AND status='Disetujui'", [$tgl, $id]);
    }
    return $n;
}

/** Kembalikan Disetujui → Draft (slip tetap menyimpan nomor lama agar tidak ada nomor ganda). */
function payroll_reopen(array $ids): int
{
    $n = 0;
    foreach ($ids as $id) {
        $n += db_exec("UPDATE penggajian SET status='Draft', disetujui_oleh=NULL, tgl_disetujui=NULL WHERE id_penggajian=? AND status='Disetujui'", [$id]);
    }
    return $n;
}

/** Data lengkap slip (snapshot). Null bila tidak ada. */
function slip_data(string $idPenggajian): ?array
{
    $p = db_one(
        'SELECT p.*, g.nama_guru, g.nipm, g.nuptk, g.status_kepegawaian, g.id_user, g.nama_bank, g.no_rekening, g.atas_nama_rekening, j.nama_jabatan, u.username AS pembuat, ua.username AS penyetuju
         FROM penggajian p JOIN guru g ON g.id_guru = p.id_guru LEFT JOIN jabatan j ON j.id_jabatan = g.id_jabatan
         LEFT JOIN user u ON u.id_user = p.dibuat_oleh LEFT JOIN user ua ON ua.id_user = p.disetujui_oleh WHERE p.id_penggajian = ?',
        [$idPenggajian]
    );
    if (!$p) {
        return null;
    }
    $p['detail'] = db_all('SELECT * FROM penggajian_detail WHERE id_penggajian = ? ORDER BY urutan, id', [$idPenggajian]);
    if (!$p['detail']) {
        $p['detail'] = slip_detail_legacy($p);
    }
    return $p;
}

/** Rincian untuk data lama (sebelum ada penggajian_detail) disusun dari kolom snapshot. */
function slip_detail_legacy(array $p): array
{
    $d = [];
    $add = function ($kode, $nama, $jenis, $nom, $ket = '') use (&$d) {
        if ((float)$nom > 0) {
            $d[] = ['kode' => $kode, 'nama' => $nama, 'jenis' => $jenis, 'nominal' => $nom, 'keterangan' => $ket];
        }
    };
    $add('GAJI_POKOK', 'Gaji Pokok', 'Pendapatan', $p['gaji_pokok']);
    $add('TUNJ_BERAS', 'Tunjangan Beras', 'Pendapatan', $p['tunjangan_beras']);
    $add('TUNJ_KEHADIRAN', 'Tunjangan Kehadiran', 'Pendapatan', $p['tunjangan_kehadiran']);
    $add('TUNJ_PASANGAN', 'Tunjangan Suami/Istri', 'Pendapatan', $p['tunjangan_suami_istri']);
    $add('TUNJ_ANAK', 'Tunjangan Anak', 'Pendapatan', $p['tunjangan_anak']);
    $add('PEND_LAIN', 'Pendapatan Lain', 'Pendapatan', $p['pendapatan_lain']);
    $add('BPJS', 'Potongan BPJS', 'Potongan', $p['potongan_bpjs'], $p['potongan_bpjs_persen'] . '% gaji pokok');
    $add('INFAK', 'Infak', 'Potongan', $p['infak'], $p['infak_persen'] . '% gaji pokok');
    $add('TERLAMBAT', 'Potongan Keterlambatan', 'Potongan', $p['potongan_terlambat']);
    $add('ALFA', 'Potongan Tidak Hadir (Alfa)', 'Potongan', $p['potongan_alfa']);
    $add('POT_LAIN', 'Potongan Lain', 'Potongan', $p['potongan_lain']);
    $add('PPH21', 'PPh Pasal 21', 'Potongan', $p['pph21']);
    return $d;
}

/** Boleh melihat slip ini? Admin/kepsek: semua; guru: miliknya dan sudah disetujui. */
function slip_boleh_lihat(array $p): bool
{
    if (has_role('admin', 'kepala_sekolah')) {
        return true;
    }
    return has_role('guru') && $p['id_user'] && $p['id_user'] === current_user_id() && $p['status'] !== 'Draft';
}
