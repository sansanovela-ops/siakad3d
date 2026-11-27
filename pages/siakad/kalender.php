<?php
require_once __DIR__ . '/../../includes/crud.php';
crud_run([
    'table' => 'kalender_akademik', 'pk' => 'id', 'title' => 'Kalender Akademik & Hari Libur',
    'subtitle' => 'Tanggal yang bertanda "libur" otomatis dikeluarkan dari hari kerja guru (presensi, rekap, tunjangan kehadiran proporsional).',
    'roles_read' => ['admin', 'kepala_sekolah', 'guru'], 'roles_write' => ['admin'],
    'search' => ['nama', 'jenis'], 'order' => 'tgl_mulai DESC',
    'list' => [
        ['col' => 'tgl_mulai', 'label' => 'Mulai', 'fmt' => 'date'], ['col' => 'tgl_selesai', 'label' => 'Selesai', 'fmt' => 'date'],
        ['col' => 'nama', 'label' => 'Kegiatan'], ['col' => 'jenis', 'label' => 'Jenis'],
        ['col' => 'libur', 'label' => 'Libur?', 'fmt' => fn($v) => $v ? ui_badge('Libur', 'red') : ui_badge('Efektif', 'green')],
    ],
    'fields' => [
        ['name' => 'nama', 'label' => 'Nama kegiatan/libur', 'required' => true, 'max' => 150, 'col' => 'sm:col-span-2'],
        ['name' => 'jenis', 'label' => 'Jenis', 'type' => 'select', 'required' => true, 'options' => array_combine($j = ['Libur Nasional', 'Libur Semester', 'Cuti Bersama', 'Ujian', 'Kegiatan Sekolah', 'Rapat/Pelatihan'], $j), 'default' => 'Libur Nasional'],
        ['name' => 'libur', 'label' => 'Hari libur (tidak ada KBM/kerja)', 'type' => 'checkbox', 'default' => 1],
        ['name' => 'tgl_mulai', 'label' => 'Tanggal mulai', 'type' => 'date', 'required' => true],
        ['name' => 'tgl_selesai', 'label' => 'Tanggal selesai', 'type' => 'date', 'required' => true],
    ],
    'validate' => fn($d) => ($d['tgl_selesai'] < $d['tgl_mulai'] ? 'Tanggal selesai tidak boleh sebelum tanggal mulai.' : null),
]);
