@extends('layouts.admin')

@section('title', 'Data Latih')
@section('screen', 'data')

@section('content')
    @include('shared.modul-data', [
        'module' => 'training',
        'heading' => 'Data Latih',
        'description' => 'Tinjau 14 kasus ilustrasi dari proposal dan coba tambah atau ubah data di browser.',
        'addLabel' => 'Tambah data',
        'search' => 'Cari penyakit, nilai, atau kelas',
    ])
@endsection
