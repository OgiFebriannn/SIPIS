<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#174531">
    <title>@yield('title', 'SPK Daun Pisang') | SPK Daun Pisang</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body data-screen="@yield('screen')" data-login="{{ route('login') }}">
    @yield('body')
    <div class="toast" role="status" aria-live="polite" hidden></div>
    <noscript><p class="notice">Aktifkan JavaScript untuk mencoba alur demo.</p></noscript>
</body>
</html>
