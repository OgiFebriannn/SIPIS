<?php
declare(strict_types=1);

namespace Sipis\Core;

final class Request
{
    private ?array $json = null;

    public function __construct(
        public readonly string $method,
        public readonly string $path,
        public array $params = [],   // parameter path, mis. {id}
    ) {
    }

    public static function fromGlobals(): self
    {
        $path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
        // Buang prefix /api agar route ditulis tanpa prefix.
        $path = preg_replace('#^/api#', '', $path) ?: '/';
        $path = '/' . trim($path, '/');
        return new self(strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET'), $path);
    }

    /** Body JSON sebagai array (kosong bila tidak ada / tidak valid). */
    public function body(): array
    {
        if ($this->json === null) {
            $raw = file_get_contents('php://input') ?: '';
            $data = $raw !== '' ? json_decode($raw, true) : [];
            if ($raw !== '' && !is_array($data)) {
                throw new HttpException(400, 'Format data tidak valid (harus JSON)');
            }
            $this->json = $data ?? [];
        }
        return $this->json;
    }

    public function input(string $key, mixed $default = null): mixed
    {
        $value = $this->body()[$key] ?? $default;
        return is_string($value) ? trim($value) : $value;
    }

    public function query(string $key, mixed $default = null): mixed
    {
        $value = $_GET[$key] ?? $default;
        return is_string($value) ? trim($value) : $value;
    }

    public function param(string $key): string
    {
        return $this->params[$key] ?? '';
    }

    public function intParam(string $key): int
    {
        $v = $this->param($key);
        if (!ctype_digit($v)) {
            throw HttpException::tidakDitemukan();
        }
        return (int) $v;
    }

    /** Paginasi standar: [page, per_page, offset]. */
    public function pagination(int $default = 20, int $max = 200): array
    {
        $page = max(1, (int) $this->query('page', 1));
        $per = (int) $this->query('per_page', $default);
        $per = $per < 1 ? $default : min($per, $max);
        return [$page, $per, ($page - 1) * $per];
    }
}
