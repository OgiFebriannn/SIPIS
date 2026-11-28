@extends('layouts.admin')

@section('title', 'Dasbor')
@section('screen', 'admin-dashboard')

@section('content')
    <section class="hero">
        <div class="hero-copy">
            <h1>Dasbor Admin</h1>
            <p>Pantau data penyakit, model prioritas, dan penilaian kondisi kebun dalam satu tempat.</p>
            <a class="btn btn-lime" href="{{ route('admin.data-latih.index') }}">Kelola data latih <x-ui.ikon nama="arrow" /></a>
        </div>
        <div class="hero-photo" style="--farm: url('{{ $previewData['farm'] }}')">
            <a href="{{ $previewData['credits']['farm'] }}">Foto · Brian Snelson</a>
        </div>
    </section>

    <div class="metrics-grid dashboard-metrics">
        @foreach ([
            ['diseases', 'Data penyakit', 'leaf', 'admin.penyakit.index'],
            ['attributes', 'Atribut penilaian', 'list', 'admin.atribut.index'],
            ['training', 'Data latih', 'table', 'admin.data-latih.index'],
            ['history', 'Hasil tersimpan', 'history', 'admin.riwayat.index'],
        ] as [$key, $label, $icon, $target])
            <a class="panel metric" href="{{ route($target) }}"><span class="metric-icon"><x-ui.ikon :nama="$icon" /></span><div><strong data-count="{{ $key }}">—</strong><small>{{ $label }}</small></div><x-ui.ikon nama="arrow" class="metric-arrow" /></a>
        @endforeach
    </div>

    <div class="split-grid">
        <section class="panel padded">
            <div class="section-header"><h2>Riwayat terbaru</h2><a class="text-link" href="{{ route('admin.riwayat.index') }}">Lihat semua <x-ui.ikon nama="arrow" /></a></div>
            <div class="table-scroll" data-history-table data-limit="3" data-detail-url="{{ route('admin.riwayat.show') }}"></div>
        </section>
        <section class="panel padded model-summary">
            <span class="metric-icon"><x-ui.ikon nama="tree" /></span>
            <h2>Model C4.5</h2>
            <p>Menentukan prioritas penanganan berdasarkan kondisi kebun.</p>
            <dl><div><dt>Model demo</dt><dd data-model-status>—</dd></div><div><dt>Akurasi evaluasi terakhir</dt><dd data-dashboard-accuracy>Belum dievaluasi</dd></div></dl>
            <a class="text-link" href="{{ route('admin.model.pohon') }}">Buka model <x-ui.ikon nama="arrow" /></a>
        </section>
    </div>

    <section class="content-section">
        <div class="section-header"><h2>Penyakit dalam lingkup penelitian</h2></div>
        <x-ui.kartu-penyakit :preview-data="$previewData" />
    </section>
@endsection
