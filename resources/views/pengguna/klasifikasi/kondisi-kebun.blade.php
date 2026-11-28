@extends('layouts.pengguna')

@section('title', 'Klasifikasi')
@section('screen', 'garden-form')

@section('content')
    <ol class="steps" aria-label="Langkah klasifikasi"><li><span>1</span> Pilih penyakit</li><li aria-current="step"><span>2</span> Isi kondisi kebun</li></ol>
    <x-ui.halaman judul="Isi kondisi kebun" deskripsi="Isi keenam keterangan berikut untuk melihat contoh hasil prioritas." />
    <div class="panel form-panel">
        <div class="section-header"><h2>Kondisi kebun</h2><span class="tag" data-selected-disease></span></div>
        <form data-garden-form data-back="{{ route('pengguna.klasifikasi.pilih-penyakit') }}" data-next="{{ route('pengguna.klasifikasi.hasil') }}">
            <div class="field-grid" data-field-grid></div>
            <p class="notice error" data-garden-error role="alert" hidden></p>
            <div class="form-actions">
                <a class="btn btn-secondary" href="{{ route('pengguna.klasifikasi.pilih-penyakit') }}">Kembali</a>
                <button type="submit" class="btn btn-primary">Proses klasifikasi <x-ui.ikon nama="arrow" /></button>
            </div>
        </form>
    </div>
@endsection
