<?php
require_once __DIR__ . '/../includes/crud.php';
crud_run([
    'table' => 'komponen_gaji', 'pk' => 'id', 'title' => 'Komponen Gaji',
    'subtitle' => 'Tunjangan/potongan tambahan di luar gaji pokok. Pasang ke guru lewat Profil Guru → Komponen Gaji.',
    'roles_read' => ['admin', 'kepala_sekolah'], 'roles_write' => ['admin'],
    'search' => ['kode', 'nama'], 'order' => 'urutan, nama',
    'list' => [
        ['col' => 'kode', 'label' => 'Kode'], ['col' => 'nama', 'label' => 'Nama'],
        ['col' => 'jenis', 'label' => 'Jenis', 'fmt' => fn($v) => ui_badge($v, $v === 'Potongan' ? 'red' : 'green')],
        ['col' => 'metode', 'label' => 'Metode', 'fmt' => fn($v) => e(['Tetap' => 'Nominal tetap', 'Persen_Pokok' => '% gaji pokok', 'Per_JTM' => 'Per JTM'][$v] ?? $v)],
        ['col' => 'nilai', 'label' => 'Nilai standar', 'right' => true, 'fmt' => fn($v, $r) => e($r['metode'] === 'Persen_Pokok' ? rtrim(rtrim(number_format((float)$v, 2, ',', '.'), '0'), ',') . '%' : rupiah($v))],
        ['col' => 'aktif', 'label' => 'Aktif', 'fmt' => 'bool'],
    ],
    'fields' => [
        ['name' => 'kode', 'label' => 'Kode (unik, huruf besar)', 'required' => true, 'max' => 30, 'pattern' => '[A-Z0-9_]+', 'help' => 'Contoh: TUNJ_JABATAN'],
        ['name' => 'nama', 'label' => 'Nama komponen', 'required' => true, 'max' => 100],
        ['name' => 'jenis', 'label' => 'Jenis', 'type' => 'select', 'required' => true, 'options' => ['Pendapatan' => 'Pendapatan', 'Potongan' => 'Potongan']],
        ['name' => 'metode', 'label' => 'Metode hitung', 'type' => 'select', 'required' => true, 'options' => ['Tetap' => 'Nominal tetap', 'Persen_Pokok' => 'Persen dari gaji pokok', 'Per_JTM' => 'Nilai × jumlah JTM (jam/minggu)']],
        ['name' => 'nilai', 'label' => 'Nilai standar (Rp atau %)', 'type' => 'number', 'step' => 'any', 'min' => 0, 'required' => true, 'default' => 0],
        ['name' => 'urutan', 'label' => 'Urutan tampil', 'type' => 'number', 'default' => 100],
        ['name' => 'aktif', 'label' => 'Aktif', 'type' => 'checkbox', 'default' => 1],
    ],
    'validate' => function (array $d, string $id) {
        if (!preg_match('/^[A-Z0-9_]+$/', (string)$d['kode'])) {
            return 'Kode hanya boleh huruf besar, angka, dan garis bawah.';
        }
        if ($d['metode'] === 'Persen_Pokok' && (float)$d['nilai'] > 100) {
            return 'Persentase tidak boleh lebih dari 100.';
        }
        return null;
    },
    'delete_guard' => [['sql' => 'SELECT COUNT(*) FROM guru_komponen WHERE id_komponen = ?', 'msg' => 'Komponen masih dipasang pada guru. Lepas dulu atau nonaktifkan.']],
]);
