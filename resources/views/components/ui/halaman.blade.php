@props(['judul', 'deskripsi' => null])
<div class="page-heading">
    <div><h1>{{ $judul }}</h1>@if ($deskripsi)<p class="intro">{{ $deskripsi }}</p>@endif</div>
    @isset($aksi)<div class="page-actions">{{ $aksi }}</div>@endisset
</div>
