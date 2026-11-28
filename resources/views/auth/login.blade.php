@extends('layouts.auth')

@section('title', 'Masuk')
@section('screen', 'login')

@section('content')
    <div class="login-form">
        <h1>Masuk</h1>
        <p class="intro">Gunakan akun demo untuk mencoba sistem prioritas penanganan penyakit daun pisang.</p>
        @if (app()->isLocal())
            <div class="notice" data-login-message hidden role="status"></div>
            <form data-login-form data-admin="{{ route('admin.dashboard') }}" data-pengguna="{{ route('pengguna.dashboard') }}">
                <label class="field">Nama pengguna <input name="username" autocomplete="username" required></label>
                <label class="field">Kata sandi
                    <span class="password-wrap"><input name="password" type="password" autocomplete="current-password" required><button type="button" class="icon-button" data-password aria-label="Tampilkan kata sandi" aria-pressed="false"><x-ui.ikon nama="eye" /></button></span>
                </label>
                <p class="notice error" data-login-error role="alert" hidden></p>
                <button type="submit" class="btn btn-primary w-full">Masuk <x-ui.ikon nama="arrow" /></button>
            </form>
            <div class="demo-accounts">
                <p>Akun demo <span>· kata sandi <code>demo123</code></span></p>
                <div class="flex flex-wrap gap-2">
                    <button type="button" class="btn btn-secondary" data-account="pengguna">Isi akun Pengguna</button>
                    <button type="button" class="btn btn-secondary" data-account="admin">Isi akun Admin</button>
                </div>
            </div>
        @else
            <p class="notice">Demo tersedia di lingkungan lokal.</p>
        @endif
    </div>
@endsection
