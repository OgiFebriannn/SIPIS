<?php
/**
 * Konfigurasi SIPIS. Nilai lokal (kredensial) bisa ditimpa di config.local.php
 * yang mengembalikan array dengan kunci yang sama.
 */
$config = [
    'db' => [
        'host'    => '127.0.0.1',
        'port'    => 3306,
        'name'    => getenv('SIPIS_DB_NAME') ?: 'sipis_db', // tes API memakai SIPIS_DB_NAME=sipis_test
        'user'    => 'root',
        'pass'    => '',
        'charset' => 'utf8mb4',
    ],
    'c45' => [
        'm'                 => 2,     // minimal data per cabang (pemisahan sah)
        'cf'                => 0.25,  // confidence factor pruning
        'z'                 => 0.69,  // nilai z untuk CF 25%
        'k'                 => 10,    // jumlah lipatan cross validation
        'seed'              => 42,
        'min_data_bangun'   => 4,
        'min_data_evaluasi' => 10,
    ],
    'upload' => [
        'dir'       => __DIR__ . '/public/uploads/penyakit',
        'url'       => '/uploads/penyakit',
        'max_bytes' => 2 * 1024 * 1024,
    ],
    'session_name' => 'SIPISSESS',
    'timezone'     => 'Asia/Makassar', // WITA (Kalimantan Timur)
];

$local = __DIR__ . '/config.local.php';
if (is_file($local)) {
    $config = array_replace_recursive($config, require $local);
}

return $config;
