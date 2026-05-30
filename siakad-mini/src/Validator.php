<?php

declare(strict_types=1);

class Validator {
    private array $errors = [];

    public function required(string $field, string $value, string $label): self {
        if (empty(trim($value))) {
            $this->errors[$field] = "{$label} wajib diisi.";
        }
        return $this;
    }

    public function minLength(string $field, string $value, int $min, string $label): self {
        if (!isset($this->errors[$field]) && mb_strlen(trim($value)) < $min) {
            $this->errors[$field] = "{$label} minimal {$min} karakter.";
        }
        return $this;
    }

    public function maxLength(string $field, string $value, int $max, string $label): self {
        if (!isset($this->errors[$field]) && mb_strlen(trim($value)) > $max) {
            $this->errors[$field] = "{$label} maksimal {$max} karakter.";
        }
        return $this;
    }

    public function email(string $field, string $value): self {
        if (!isset($this->errors[$field]) && !empty($value) && !filter_var($value, FILTER_VALIDATE_EMAIL)) {
            $this->errors[$field] = "Format email tidak valid.";
        }
        return $this;
    }

    public function nidn(string $field, string $value): self {
        if (!isset($this->errors[$field]) && !preg_match('/^[0-9]{10}$/', $value)) {
            $this->errors[$field] = "NIDN harus 10 digit angka.";
        }
        return $this;
    }

    public function inList(string $field, string $value, array $allowed, string $label): self {
        if (!isset($this->errors[$field]) && !in_array($value, $allowed, true)) {
            $this->errors[$field] = "{$label} tidak valid.";
        }
        return $this;
    }

    public function hasErrors(): bool {
        return !empty($this->errors);
    }

    public function errors(): array {
        return $this->errors;
    }

    public function error(string $field): string {
        return $this->errors[$field] ?? '';
    }
}
