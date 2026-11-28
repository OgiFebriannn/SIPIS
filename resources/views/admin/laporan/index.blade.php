@extends('layouts.admin')

@section('title', 'Laporan')

@section('content')
    <x-ui.halaman judul="Laporan prioritas" deskripsi="Cetak daftar hasil klasifikasi yang tersimpan di browser ini.">
        <x-slot:aksi><button class="btn btn-primary" type="button" data-print><x-ui.ikon nama="printer" /> Cetak laporan</button></x-slot:aksi>
    </x-ui.halaman>
    <section class="panel" data-report>
        <div class="report-title"><strong>SPK Daun Pisang</strong><p>Data ilustrasi · Laporan prioritas penanganan</p></div>
        <div class="table-scroll" data-history-table data-report-table></div>
    </section>
@endsection
