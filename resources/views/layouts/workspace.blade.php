@extends('layouts.base')

@section('body')
    <div class="workspace" data-protected="{{ $area === 'Admin' ? 'admin' : 'pengguna' }}" hidden>
        <aside class="sidebar" id="sidebar">
            <div class="sidebar-head">
                <a class="brand-link" href="{{ route($area === 'Admin' ? 'admin.dashboard' : 'pengguna.dashboard') }}"><x-ui.merek /></a>
                <button type="button" class="icon-button menu-toggle" data-sidebar-close aria-label="Tutup menu"><x-ui.ikon nama="close" /></button>
            </div>
            <x-navigasi.sidebar :items="$items" />
            <div class="sidebar-bottom">
                <button class="logout" type="button" data-logout><x-ui.ikon nama="exit" /> Keluar</button>
            </div>
        </aside>
        <button type="button" class="menu-overlay" data-menu-close tabindex="-1" aria-label="Tutup menu"></button>
        <div class="workspace-body">
            <x-navigasi.header :area="$area" />
            <main class="content" id="main-content">
                @yield('content')
            </main>
        </div>
    </div>
    <main class="access-shell" data-access-denied hidden>
        <x-ui.merek />
        <h1>Akses ditolak</h1>
        <p>Halaman ini tidak tersedia untuk peran yang sedang masuk.</p>
        <a class="btn btn-primary" href="{{ route('pengguna.dashboard') }}" data-own-dashboard data-admin="{{ route('admin.dashboard') }}">Kembali ke dasbor <x-ui.ikon nama="arrow" /></a>
    </main>
    <script type="application/json" id="preview-data">@json($previewData, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT)</script>
@endsection
