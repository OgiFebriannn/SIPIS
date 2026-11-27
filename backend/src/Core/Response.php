<?php
declare(strict_types=1);

namespace Sipis\Core;

final class Response
{
    private const JSON_FLAGS = JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRESERVE_ZERO_FRACTION;

    public static function ok(mixed $data = null, ?array $meta = null, int $status = 200): void
    {
        $body = ['ok' => true, 'data' => $data];
        if ($meta !== null) {
            $body['meta'] = $meta;
        }
        self::json($body, $status);
    }

    public static function error(int $status, string $pesan, array $errors = []): void
    {
        $body = ['ok' => false, 'pesan' => $pesan];
        if ($errors) {
            $body['errors'] = $errors;
        }
        self::json($body, $status);
    }

    public static function json(array $body, int $status = 200): void
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        echo json_encode($body, self::JSON_FLAGS);
    }

    /** Kirim CSV (dengan BOM agar Excel membaca UTF-8). */
    public static function csv(string $namaFile, array $header, array $rows): void
    {
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $namaFile . '"');
        $out = fopen('php://output', 'w');
        fwrite($out, "\xEF\xBB\xBF");
        fputcsv($out, $header, ';');
        foreach ($rows as $row) {
            fputcsv($out, $row, ';');
        }
        fclose($out);
    }
}
