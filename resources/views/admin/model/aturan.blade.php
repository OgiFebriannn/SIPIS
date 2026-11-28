@extends('layouts.admin')

@section('title', 'Aturan IF–THEN')
@section('screen', 'rules')

@section('content')
    <x-ui.halaman judul="Aturan IF–THEN" deskripsi="Lihat kondisi dan kelas prioritas pada setiap aturan ilustrasi." />
    <nav class="tabs" aria-label="Tampilan model"><a href="{{ route('admin.model.pohon') }}">Pohon keputusan</a><a aria-current="page" href="{{ route('admin.model.aturan') }}">Aturan IF–THEN</a></nav>
    <div class="panel">
        <div class="toolbar">
            <label class="inline-field">Prioritas <select data-rules-filter><option value="">Semua</option><option>Tinggi</option><option>Sedang</option><option>Rendah</option></select></label>
            <div class="flex flex-wrap gap-2"><button class="btn btn-secondary" type="button" data-rules-refresh>Segarkan</button><button class="btn btn-secondary" type="button" data-rules-export>Ekspor CSV</button></div>
        </div>
        <div class="table-scroll" data-rules-table></div>
    </div>
    <section class="panel padded content-section"><h2>Kode atribut</h2><dl class="detail-list">@foreach ($previewData['attributes'] as $attribute)<div><dt>{{ $attribute['code'] }}</dt><dd>{{ $attribute['name'] }}</dd></div>@endforeach</dl></section>
@endsection
