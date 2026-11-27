<?php
declare(strict_types=1);

namespace Sipis\Core;

/** Exception yang langsung diterjemahkan menjadi respons JSON dengan kode HTTP tertentu. */
class HttpException extends \RuntimeException
{
    public function __construct(
        public readonly int $status,
        string $pesan,
        public readonly array $errors = [],
    ) {
        parent::__construct($pesan, $status);
    }

    public static function validasi(array $errors, string $pesan = 'Data yang dikirim belum valid'): self
    {
        return new self(422, $pesan, $errors);
    }

    public static function tidakDitemukan(string $apa = 'Data'): self
    {
        return new self(404, "$apa tidak ditemukan");
    }
}
