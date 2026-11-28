@extends('layouts.workspace', [
    'area' => 'Pengguna',
    'items' => [
        'Ruang kerja' => [
            'pengguna.dashboard' => ['Dasbor', 'home', 'pengguna.dashboard'],
            'pengguna.klasifikasi.pilih-penyakit' => ['Klasifikasi', 'leaf', 'pengguna.klasifikasi.*'],
            'pengguna.riwayat.index' => ['Riwayat Klasifikasi', 'history', 'pengguna.riwayat.*'],
        ],
    ],
])
