<?php
require_once __DIR__ . '/../../includes/crud.php';
crud_run([
    'table' => 'mapel', 'pk' => 'id_mapel', 'title' => 'Mata Pelajaran', 'subtitle' => 'Daftar mata pelajaran dan KKM.',
    'roles_read' => ['admin', 'kepala_sekolah', 'guru'], 'roles_write' => ['admin'],
    'search' => ['kode', 'nama_mapel', 'kelompok'], 'order' => 'urutan, nama_mapel',
    'list' => [['col' => 'kode', 'label' => 'Kode'], ['col' => 'nama_mapel', 'label' => 'Mata pelajaran'], ['col' => 'kelompok', 'label' => 'Kelompok'], ['col' => 'kkm', 'label' => 'KKM', 'right' => true], ['col' => 'aktif', 'label' => 'Aktif', 'fmt' => 'bool']],
    'fields' => [
        ['name' => 'kode', 'label' => 'Kode', 'required' => true, 'max' => 15],
        ['name' => 'nama_mapel', 'label' => 'Nama mata pelajaran', 'required' => true, 'max' => 80],
        ['name' => 'kelompok', 'label' => 'Kelompok', 'required' => true, 'max' => 40, 'default' => 'Umum'],
        ['name' => 'kkm', 'label' => 'KKM', 'type' => 'number', 'min' => 0, 'required' => true, 'default' => 70],
        ['name' => 'urutan', 'label' => 'Urutan di rapor', 'type' => 'number', 'default' => 100],
        ['name' => 'aktif', 'label' => 'Aktif', 'type' => 'checkbox', 'default' => 1],
    ],
    'validate' => fn($d) => ((float)$d['kkm'] > 100 ? 'KKM maksimal 100.' : null),
    'delete_guard' => [['sql' => 'SELECT COUNT(*) FROM penugasan_mengajar WHERE id_mapel = ?', 'msg' => 'Mata pelajaran sudah dipakai pada penugasan mengajar. Nonaktifkan saja.']],
]);
