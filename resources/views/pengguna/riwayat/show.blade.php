@extends('layouts.pengguna')

@section('title', 'Detail klasifikasi')

@section('content')
    @include('shared.detail-riwayat', ['backUrl' => route('pengguna.riwayat.index')])
@endsection
