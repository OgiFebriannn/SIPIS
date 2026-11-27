<?php
declare(strict_types=1);

namespace Sipis\Core;

/**
 * Validator sederhana. Kumpulkan semua error per field, lalu panggil validate()
 * yang melempar HttpException 422 bila ada error.
 */
final class Validator
{
    private array $errors = [];

    public function __construct(private array $data)
    {
    }

    public function value(string $field): mixed
    {
        $v = $this->data[$field] ?? null;
        return is_string($v) ? trim($v) : $v;
    }

    public function required(string $field, string $label): self
    {
        $v = $this->value($field);
        if ($v === null || $v === '' || (is_array($v) && !$v)) {
            $this->errors[$field] ??= "$label wajib diisi";
        }
        return $this;
    }

    public function in(string $field, array $pilihan, string $label): self
    {
        $v = $this->value($field);
        if ($v !== null && $v !== '' && !in_array($v, $pilihan, true)) {
            $this->errors[$field] ??= "Nilai '" . (is_scalar($v) ? $v : '?') . "' tidak sesuai pilihan $label";
        }
        return $this;
    }

    public function maxLength(string $field, int $max, string $label): self
    {
        $v = $this->value($field);
        if (is_string($v) && mb_strlen($v) > $max) {
            $this->errors[$field] ??= "$label maksimal $max karakter";
        }
        return $this;
    }

    public function minLength(string $field, int $min, string $label): self
    {
        $v = $this->value($field);
        if (is_string($v) && $v !== '' && mb_strlen($v) < $min) {
            $this->errors[$field] ??= "$label minimal $min karakter";
        }
        return $this;
    }

    public function integer(string $field, string $label, ?int $min = null): self
    {
        $v = $this->value($field);
        if ($v === null || $v === '') {
            return $this;
        }
        if (filter_var($v, FILTER_VALIDATE_INT) === false || ($min !== null && (int) $v < $min)) {
            $this->errors[$field] ??= "$label harus berupa bilangan bulat" . ($min !== null ? " ≥ $min" : '');
        }
        return $this;
    }

    public function numeric(string $field, string $label): self
    {
        $v = $this->value($field);
        if ($v !== null && $v !== '' && !is_numeric($v)) {
            $this->errors[$field] ??= "$label harus berupa angka";
        }
        return $this;
    }

    public function pattern(string $field, string $regex, string $pesan): self
    {
        $v = $this->value($field);
        if (is_string($v) && $v !== '' && !preg_match($regex, $v)) {
            $this->errors[$field] ??= $pesan;
        }
        return $this;
    }

    public function addError(string $field, string $pesan): self
    {
        $this->errors[$field] ??= $pesan;
        return $this;
    }

    public function errors(): array
    {
        return $this->errors;
    }

    public function validate(string $pesan = 'Data yang dikirim belum valid'): void
    {
        if ($this->errors) {
            throw HttpException::validasi($this->errors, $pesan);
        }
    }
}
