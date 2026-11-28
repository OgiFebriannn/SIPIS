@extends('layouts.pengguna')

@section('title', 'Hasil klasifikasi')
@section('screen', 'result')

@section('content')
    <x-ui.halaman judul="Hasil klasifikasi" deskripsi="Lihat contoh prioritas, aturan yang digunakan, dan tindakan berdasarkan kelasnya." />
    <div data-result></div>
    <div class="form-actions" data-result-actions>
        <a class="btn btn-secondary" href="{{ route('pengguna.klasifikasi.kondisi-kebun') }}">Kembali ke kondisi kebun</a>
        <button class="btn btn-primary" type="button" data-save-result data-history="{{ route('pengguna.riwayat.index') }}"><x-ui.ikon nama="check" /> Simpan ke riwayat</button>
    </div>
    <p class="media-credit">Foto gejala dari <a href="{{ $previewData['credits']['diseases'] }}">BananaLSD</a> · <a href="https://creativecommons.org/licenses/by/4.0/">CC BY 4.0</a></p>
@endsection
