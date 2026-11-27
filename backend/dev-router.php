<?php
// Server pengembangan. Jalankan dari D:\SIPIS:
//   php -S localhost:8000 -t frontend backend/dev-router.php
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?: '/';

if (str_starts_with($path, '/api/') || $path === '/api') {
    require __DIR__ . '/public/index.php';
    return true;
}

if (str_starts_with($path, '/uploads/')) {
    $file = realpath(__DIR__ . '/public' . $path);
    $base = realpath(__DIR__ . '/public/uploads');
    if ($file && $base && str_starts_with($file, $base) && is_file($file)) {
        header('Content-Type: ' . mime_content_type($file));
        header('Cache-Control: public, max-age=300');
        readfile($file);
        return true;
    }
    http_response_code(404);
    return true;
}

if ($path === '/') {
    header('Location: /index.html');
    return true;
}

return false; // file statis dari folder frontend
