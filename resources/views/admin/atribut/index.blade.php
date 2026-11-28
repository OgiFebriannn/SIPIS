@extends('layouts.admin')

@section('title', 'Atribut')
@section('screen', 'data')

@section('content')
    @include('shared.modul-data', [
        'module' => 'attributes',
        'heading' => 'Atribut',
        'description' => 'Lihat kode, tipe, dan pilihan nilai kondisi kebun. Perubahan di sini berlaku untuk daftar demo.',
        'addLabel' => 'Tambah atribut',
        'search' => 'Cari atribut',
    ])
@endsection
