<?php
declare(strict_types=1);

namespace App\Core;

final class Validator
{
/** @var array<string, list<string>> */
    private array $errors = [];

    public function required(string $field, mixed $value): self
    {
        if (trim((string) $value) === '') {
            $this->errors[$field][] = 'This field is required.';
        }

        return $this;
    }

    public function email(string $field, mixed $value): self
    {
        if ($value !== '' && filter_var($value, FILTER_VALIDATE_EMAIL) === false) {
            $this->errors[$field][] = 'Enter a valid email address.';
        }

        return $this;
    }

    public function min(string $field, mixed $value, int $length): self
    {
        if (mb_strlen((string) $value) < $length) {
            $this->errors[$field][] = "Minimum length is {$length}.";
        }

        return $this;
    }

    public function max(string $field, mixed $value, int $length): self
    {
        if (mb_strlen((string) $value) > $length) {
            $this->errors[$field][] = "Maximum length is {$length}.";
        }

        return $this;
    }

    public function numericRange(
        string $field,
        mixed $value,
        float $min,
        float $max
    ): self {
        if (!is_numeric($value) || (float) $value < $min || (float) $value > $max) {
            $this->errors[$field][] = "Value must be between {$min} and {$max}.";
        }

        return $this;
    }

    public function unique(
        string $field,
        mixed $value,
        string $table,
        string $column
    ): self {
        if ($value === '') {
            return $this;
        }

        if (
            !preg_match('/^[a-zA-Z_][a-zA-Z0-9_]*$/', $table) ||
            !preg_match('/^[a-zA-Z_][a-zA-Z0-9_]*$/', $column)
        ) {
            throw new \InvalidArgumentException('Invalid SQL identifier.');
        }

        $pdo = Database::connect();

        $sql = "SELECT COUNT(*) FROM `{$table}` WHERE `{$column}` = ?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$value]);

        if ((int) $stmt->fetchColumn() > 0) {
            $this->errors[$field][] = 'This value already exists.';
        }

        return $this;
    }

    public function fails(): bool
    {
        return !empty($this->errors);
    }

/** @return array<string, list<string>> */
    public function errors(): array
    {
        return $this->errors;
    }
}
