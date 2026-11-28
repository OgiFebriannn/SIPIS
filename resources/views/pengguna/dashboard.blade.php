@extends('layouts.pengguna')

@section('title', 'Dasbor')
@section('screen', 'user-dashboard')

@section('content')
    <section class="hero">
        <div class="hero-copy">
            <h1>Selamat datang</h1>
            <p>Pilih penyakit yang sudah diketahui, isi kondisi kebun, lalu lihat prioritas penanganannya.</p>
            <a class="btn btn-lime" href="{{ route('pengguna.klasifikasi.pilih-penyakit') }}">Mulai klasifikasi <x-ui.ikon nama="arrow" /></a>
        </div>
        <div class="hero-photo" style="--farm: url('{{ $previewData['farm'] }}')">
            <a href="{{ $previewData['credits']['farm'] }}">Foto · Brian Snelson</a>
        </div>
    </section>
    <section class="panel padded content-section">
        <div class="section-header"><h2>Aktivitas saya</h2><a class="text-link" href="{{ route('pengguna.riwayat.index') }}">Lihat riwayat <x-ui.ikon nama="arrow" /></a></div>
        <div class="table-scroll" data-history-table data-limit="3" data-detail-url="{{ route('pengguna.riwayat.show') }}"></div>
    </section>
    <section class="content-section">
        <div class="section-header"><h2>Contoh gejala penyakit</h2></div>
        <x-ui.kartu-penyakit :preview-data="$previewData" />
    </section>
@endsection
