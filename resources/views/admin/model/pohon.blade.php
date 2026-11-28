@extends('layouts.admin')

@section('title', 'Model C4.5')
@section('screen', 'tree')

@section('content')
    <x-ui.halaman judul="Model C4.5" deskripsi="Tinjau pohon dan nilai perhitungan pada data ilustrasi proposal.">
        <x-slot:aksi><button class="btn btn-primary" type="button" data-build><x-ui.ikon nama="tree" /> Bangun pohon</button></x-slot:aksi>
    </x-ui.halaman>
    <nav class="tabs" aria-label="Tampilan model"><a aria-current="page" href="{{ route('admin.model.pohon') }}">Pohon keputusan</a><a href="{{ route('admin.model.aturan') }}">Aturan IF–THEN</a></nav>
    <p class="notice" data-model-message role="status" hidden></p>
    <div data-tree-content></div>
@endsection
