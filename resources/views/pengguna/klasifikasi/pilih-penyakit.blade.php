@extends('layouts.pengguna')

@section('title', 'Klasifikasi')
@section('screen', 'pick-disease')

@section('content')
    <ol class="steps" aria-label="Langkah klasifikasi"><li aria-current="step"><span>1</span> Pilih penyakit</li><li><span>2</span> Isi kondisi kebun</li></ol>
    <x-ui.halaman judul="Pilih penyakit" deskripsi="Pilih salah satu penyakit yang sudah diketahui pada tanamanmu." />
    <form data-pick-form data-next="{{ route('pengguna.klasifikasi.kondisi-kebun') }}">
        <div class="disease-grid" data-disease-options></div>
        <div class="form-actions"><button class="btn btn-primary" type="submit">Lanjut ke kondisi kebun <x-ui.ikon nama="arrow" /></button></div>
    </form>
    <p class="media-credit">Foto gejala dari <a href="{{ $previewData['credits']['diseases'] }}">BananaLSD</a> · <a href="https://creativecommons.org/licenses/by/4.0/">CC BY 4.0</a></p>
@endsection
