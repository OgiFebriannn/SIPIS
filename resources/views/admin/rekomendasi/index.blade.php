@extends('layouts.admin')

@section('title', 'Rekomendasi')
@section('screen', 'data')

@section('content')
    @include('shared.modul-data', [
        'module' => 'recommendations',
        'heading' => 'Rekomendasi',
        'description' => 'Kelola contoh tindakan berdasarkan penyakit dan kelas prioritas.',
        'addLabel' => 'Tambah rekomendasi',
        'search' => 'Cari rekomendasi',
    ])
@endsection
