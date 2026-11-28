@extends('layouts.base')

@section('body')
    <main class="login-layout">
        <div class="login-main">
            <x-ui.merek />
            @yield('content')
        </div>
        <aside class="login-photo" style="--farm: url('{{ $previewData['farm'] }}')" aria-label="Pemandangan kebun pisang">
            <h2>Tentukan mana yang perlu ditangani lebih dulu.</h2>
            <a href="{{ $previewData['credits']['farm'] }}">Foto kebun · Brian Snelson</a>
        </aside>
    </main>
@endsection
