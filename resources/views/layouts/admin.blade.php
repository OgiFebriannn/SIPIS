@extends('layouts.workspace', [
    'area' => 'Admin',
    'items' => [
        'Ruang kerja' => [
            'admin.dashboard' => ['Dasbor', 'home', 'admin.dashboard'],
            'admin.penyakit.index' => ['Data Penyakit', 'leaf', 'admin.penyakit.*'],
            'admin.rekomendasi.index' => ['Rekomendasi', 'note', 'admin.rekomendasi.*'],
            'admin.atribut.index' => ['Atribut', 'list', 'admin.atribut.*'],
            'admin.data-latih.index' => ['Data Latih', 'table', 'admin.data-latih.*'],
        ],
        'Model & hasil' => [
            'admin.model.pohon' => ['Model C4.5', 'tree', 'admin.model.*'],
            'admin.evaluasi.index' => ['Evaluasi Model', 'chart', 'admin.evaluasi.*'],
            'admin.riwayat.index' => ['Riwayat Klasifikasi', 'history', 'admin.riwayat.*'],
            'admin.laporan.index' => ['Laporan', 'printer', 'admin.laporan.*'],
        ],
        'Akun' => ['admin.pengguna.index' => ['Pengguna', 'users', 'admin.pengguna.*']],
    ],
])
