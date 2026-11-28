@extends('layouts.admin')

@section('title', 'Pengguna')

@section('content')
    <x-ui.halaman judul="Pengguna" deskripsi="Daftar akun yang digunakan untuk mencoba akses Admin dan Pengguna." />
    <div class="panel table-scroll">
        <table><thead><tr><th>Nama</th><th>Nama pengguna</th><th>Peran</th></tr></thead>
            <tbody><tr><td>Admin Demo</td><td>admin</td><td><span class="tag">Admin</span></td></tr>
            <tr><td>Pengguna Demo</td><td>pengguna</td><td><span class="tag">Pengguna</span></td></tr></tbody>
        </table>
    </div>
@endsection
