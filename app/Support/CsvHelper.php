<?php

namespace App\Support;

class CsvHelper
{
    public static function sanitizeCell(string|int|float|null $value): string
    {
        if ($value === null) {
            return '';
        }

        $text = (string) $value;

        if ($text !== '' && preg_match('/^\s*[=+\-@]|^[\t\r\n]/', $text) === 1) {
            return "'".$text;
        }

        return $text;
    }
}
