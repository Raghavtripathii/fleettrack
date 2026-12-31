<?php
declare(strict_types=1);

namespace App\Core;

final class CsvCell
{
    /**
     * Prefix formula-like text with an apostrophe before CSV serialization.
     * Numeric decimal strings (including negative coordinates) stay numeric.
     * This reduces formula interpretation risk, not a guarantee for every
     * spreadsheet program or subsequent save/reopen operation.
     */
    public static function safe(mixed $value): string|int|float|null
    {
        if (is_int($value) || is_float($value) || $value === null) {
            return $value;
        }
        if (!is_string($value)) {
            throw new \InvalidArgumentException('CSV fields must be scalar.');
        }
        if (preg_match('/^-?[0-9]+(?:\.[0-9]+)?$/D', $value) === 1) {
            return $value;
        }
        // Control characters, whitespace/BOM before a formula initiator,
        // and full-width variants can be interpreted by spreadsheet clients.
        if (preg_match('/^[\x00-\x1F\x7F]|^[\s\p{Z}\x{FEFF}\x{200B}]*[=+\-@＝＋－＠]/u', $value) !== 0) {
            return "'" . $value;
        }
        return $value;
    }
}
