<?php
declare(strict_types=1);

namespace Olh\Portal;

/**
 * Minimal input validator. Each rule returns null on success or an error string.
 * Use in controllers: $errors = Validator::check($_POST, ['email' => ['required','email']]);
 */
final class Validator
{
    /** @var array<string,string> */
    public array $errors = [];

    /** @var array<string,mixed> */
    public array $clean = [];

    public function __construct(private array $input) {}

    public function required(string $key, string $label = ''): self {
        $v = trim((string)($this->input[$key] ?? ''));
        if ($v === '') {
            $this->errors[$key] = ($label ?: $key) . ' is required.';
        } else {
            $this->clean[$key] = $v;
        }
        return $this;
    }

    public function email(string $key, string $label = 'Email'): self {
        if (isset($this->errors[$key])) return $this;
        $v = trim((string)($this->input[$key] ?? ''));
        if ($v === '') return $this;
        if (!filter_var($v, FILTER_VALIDATE_EMAIL)) {
            $this->errors[$key] = $label . ' is not a valid email address.';
            return $this;
        }
        $this->clean[$key] = strtolower($v);
        return $this;
    }

    public function maxLen(string $key, int $max, string $label = ''): self {
        if (isset($this->errors[$key])) return $this;
        $v = (string)($this->input[$key] ?? '');
        if (mb_strlen($v) > $max) {
            $this->errors[$key] = ($label ?: $key) . " must be at most {$max} characters.";
        }
        return $this;
    }

    public function minLen(string $key, int $min, string $label = ''): self {
        if (isset($this->errors[$key])) return $this;
        $v = (string)($this->input[$key] ?? '');
        if (mb_strlen($v) < $min) {
            $this->errors[$key] = ($label ?: $key) . " must be at least {$min} characters.";
        }
        return $this;
    }

    public function passes(): bool {
        return empty($this->errors);
    }

    public function value(string $key, mixed $default = null): mixed {
        return $this->clean[$key] ?? ($this->input[$key] ?? $default);
    }
}
