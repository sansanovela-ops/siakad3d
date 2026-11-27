<?php
require_once __DIR__ . '/../includes/crud.php';
crud_run([
    'table' => 'tunjangan', 'pk' => 'id_tunjangan', 'pk_gen' => fn() => new_id('T', 2), 'title' => 'Paket Tunjangan',
    'subtitle' => 'Tunjangan tetap per guru (dipilih pada Profil Guru → Kepegawaian). Tunjangan anak dihitung per anak sampai batas di Pengaturan.',
    'roles_read' => ['admin', 'kepala_sekolah'], 'roles_write' => ['admin'],
    'search' => ['nama_paket', 'id_tunjangan'], 'order' => 'nama_paket',
    'select' => '*, (SELECT COUNT(*) FROM guru g WHERE g.id_tunjangan = tunjangan.id_tunjangan AND g.status_aktif = \'Aktif\') AS jml_guru',
    'list' => [
        ['col' => 'nama_paket', 'label' => 'Paket'],
        ['col' => 'tunjangan_beras', 'label' => 'Beras', 'fmt' => 'rupiah', 'right' => true],
        ['col' => 'tunjangan_kehadiran', 'label' => 'Kehadiran', 'fmt' => 'rupiah', 'right' => true],
        ['col' => 'tunjangan_suami_istri', 'label' => 'Suami/Istri', 'fmt' => 'rupiah', 'right' => true],
        ['col' => 'tunjangan_anak', 'label' => 'Per anak', 'fmt' => 'rupiah', 'right' => true],
        ['col' => 'jml_guru', 'label' => 'Guru', 'right' => true],
    ],
    'fields' => [
        ['name' => 'nama_paket', 'label' => 'Nama paket', 'required' => true, 'max' => 80, 'col' => 'sm:col-span-2'],
        ['name' => 'tunjangan_beras', 'label' => 'Tunjangan beras (Rp)', 'type' => 'number', 'min' => 0, 'step' => 'any', 'default' => 0],
        ['name' => 'tunjangan_kehadiran', 'label' => 'Tunjangan kehadiran (Rp)', 'type' => 'number', 'min' => 0, 'step' => 'any', 'default' => 100000],
        ['name' => 'tunjangan_suami_istri', 'label' => 'Tunjangan suami/istri (Rp)', 'type' => 'number', 'min' => 0, 'step' => 'any', 'default' => 0],
        ['name' => 'tunjangan_anak', 'label' => 'Tunjangan per anak (Rp)', 'type' => 'number', 'min' => 0, 'step' => 'any', 'default' => 0],
    ],
    'delete_guard' => [['sql' => 'SELECT COUNT(*) FROM guru WHERE id_tunjangan = ?', 'msg' => 'Paket masih dipakai data guru.']],
]);
