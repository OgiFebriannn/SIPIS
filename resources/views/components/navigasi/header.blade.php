@props(['area'])
<header class="topbar">
    <div class="topbar-location">
        <button type="button" class="icon-button menu-toggle" data-menu aria-label="Buka menu" aria-expanded="false" aria-controls="sidebar"><x-ui.ikon nama="menu" /></button>
        <span><span class="topbar-area">{{ $area }} <span aria-hidden="true">/</span></span> <strong>@yield('title', 'Dasbor')</strong></span>
    </div>
    <div class="topbar-right">
        <span class="demo-label" title="Data dan hasil dalam aplikasi ini bersifat ilustrasi"><span></span> Mode demo</span>
        <div class="account"><span class="avatar">{{ $area === 'Admin' ? 'AD' : 'PG' }}</span><div><strong>{{ $area === 'Admin' ? 'Admin Demo' : 'Pengguna Demo' }}</strong><small>{{ $area }}</small></div></div>
    </div>
</header>
