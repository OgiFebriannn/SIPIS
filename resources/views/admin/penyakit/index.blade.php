@extends('layouts.admin')

@section('title', 'Data Penyakit')
@section('screen', 'data')

@section('content')
    @include('shared.modul-data', [
        'module' => 'diseases',
        'heading' => 'Data Penyakit',
        'description' => 'Kelola tiga penyakit yang digunakan dalam penilaian.',
        'addLabel' => 'Tambah penyakit',
        'search' => 'Cari penyakit',
    ])
@endsection
