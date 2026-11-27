<?php
/**
 * Bootstrap bersama untuk API dan skrip CLI (seed, tes).
 * Autoload sederhana: namespace Sipis\ -> folder src/.
 */
declare(strict_types=1);

spl_autoload_register(function (string $class): void {
    $prefix = 'Sipis\\';
    if (!str_starts_with($class, $prefix)) {
        return;
    }
    $file = __DIR__ . '/src/' . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
    if (is_file($file)) {
        require $file;
    }
});

$GLOBALS['sipis_config'] = require __DIR__ . '/config.php';
date_default_timezone_set($GLOBALS['sipis_config']['timezone']);

function config(string $key, mixed $default = null): mixed
{
    $value = $GLOBALS['sipis_config'];
    foreach (explode('.', $key) as $part) {
        if (!is_array($value) || !array_key_exists($part, $value)) {
            return $default;
        }
        $value = $value[$part];
    }
    return $value;
}
