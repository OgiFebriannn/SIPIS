@extends('layouts.admin')

@section('title', 'Riwayat Klasifikasi')

@section('content')
    <x-ui.halaman judul="Riwayat Klasifikasi" deskripsi="Lihat semua penilaian yang disimpan di browser ini." />
    @include('shared.riwayat', ['detailUrl' => route('admin.riwayat.show')])
@endsection
