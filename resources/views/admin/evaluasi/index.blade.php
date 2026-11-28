@extends('layouts.admin')

@section('title', 'Evaluasi Model')
@section('screen', 'evaluation')

@section('content')
    <x-ui.halaman judul="Evaluasi Model" deskripsi="Pratinjau hasil stratified 10-fold untuk pohon penuh dan pohon setelah pruning.">
        <x-slot:aksi><button class="btn btn-primary" type="button" data-evaluate><x-ui.ikon nama="chart" /> Jalankan evaluasi</button></x-slot:aksi>
    </x-ui.halaman>
    <p class="notice">Angka demo hanya untuk mencoba tampilan evaluasi. Hasil penelitian akan tersedia setelah mesin evaluasi terhubung.</p>
    <p class="notice" data-evaluation-message role="status" hidden></p>
    <div data-evaluation-content></div>
@endsection
