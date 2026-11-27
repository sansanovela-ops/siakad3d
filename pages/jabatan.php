<?php
require_once __DIR__ . '/../includes/crud.php';
crud_run([
    'table' => 'jabatan', 'pk' => 'id_jabatan', 'pk_gen' => fn() => new_id('J', 2), 'title' => 'Jabatan & Skala Gaji Pokok',
    'subtitle' => 'Gaji pokok = gaji awal jabatan + masa kerja (tahun penuh) × kenaikan per tahun.',
    'roles_read' => ['admin', 'kepala_sekolah'], 'roles_write' => ['admin'],
    'search' => ['nama_jabatan'], 'order' => 'nama_jabatan',
    'select' => '*, (SELECT COUNT(*) FROM guru g WHERE g.id_jabatan = jabatan.id_jabatan AND g.status_aktif = \'Aktif\') AS jml_guru',
    'list' => [
        ['col' => 'nama_jabatan', 'label' => 'Jabatan'],
        ['col' => 'gaji_awal', 'label' => 'Gaji awal', 'fmt' => 'rupiah', 'right' => true],
        ['col' => 'kenaikan_pertahun', 'label' => 'Kenaikan / tahun', 'fmt' => fn($v) => e((float)$v > 0 ? rupiah($v) : 'default ' . rupiah(setting('kenaikan_default', 50000))), 'right' => true],
        ['col' => 'jml_guru', 'label' => 'Guru aktif', 'right' => true],
        ['col' => 'status_aktif', 'label' => 'Status', 'fmt' => 'status'],
    ],
    'fields' => [
        ['name' => 'nama_jabatan', 'label' => 'Nama jabatan', 'required' => true, 'max' => 100],
        ['name' => 'gaji_awal', 'label' => 'Gaji awal (Rp)', 'type' => 'number', 'min' => 0, 'step' => 'any', 'required' => true],
        ['name' => 'kenaikan_pertahun', 'label' => 'Kenaikan per tahun (Rp; 0 = pakai default)', 'type' => 'number', 'min' => 0, 'step' => 'any', 'default' => 0],
        ['name' => 'status_aktif', 'label' => 'Status', 'type' => 'select', 'required' => true, 'options' => ['Aktif' => 'Aktif', 'Non-Aktif' => 'Non-Aktif'], 'default' => 'Aktif'],
    ],
    'delete_guard' => [['sql' => 'SELECT COUNT(*) FROM guru WHERE id_jabatan = ?', 'msg' => 'Jabatan masih dipakai data guru. Nonaktifkan saja bila sudah tidak digunakan.']],
]);
