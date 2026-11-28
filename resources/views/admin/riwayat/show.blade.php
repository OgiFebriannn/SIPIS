@extends('layouts.admin')

@section('title', 'Detail klasifikasi')

@section('content')
    @include('shared.detail-riwayat', ['backUrl' => route('admin.riwayat.index')])
@endsection
