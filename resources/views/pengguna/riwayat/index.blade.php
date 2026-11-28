@extends('layouts.pengguna')

@section('title', 'Riwayat Klasifikasi')

@section('content')
    <x-ui.halaman judul="Riwayat Klasifikasi" deskripsi="Buka kembali hasil penilaian yang sudah kamu simpan.">
        <x-slot:aksi><a class="btn btn-primary" href="{{ route('pengguna.klasifikasi.pilih-penyakit') }}"><x-ui.ikon nama="plus" /> Klasifikasi baru</a></x-slot:aksi>
    </x-ui.halaman>
    @include('shared.riwayat', ['detailUrl' => route('pengguna.riwayat.show')])
@endsection
