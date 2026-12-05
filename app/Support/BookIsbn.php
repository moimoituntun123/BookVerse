<?php

namespace App\Support;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

class BookIsbn
{
    public static function canonical(?string $code): ?string
    {
        $code = strtoupper(preg_replace('/[\s-]+/u', '', $code ?? '') ?? '');

        if (preg_match('/\A97[89][0-9]{10}\z/', $code)) {
            return $code === self::appendIsbn13CheckDigit(substr($code, 0, 12)) ? $code : null;
        }

        if (preg_match('/\A[0-9]{9}[0-9X]\z/', $code) && $code === self::appendIsbn10CheckDigit(substr($code, 0, 9))) {
            return self::appendIsbn13CheckDigit('978'.substr($code, 0, 9));
        }

        return null;
    }

    public static function whereMatches(Builder $variants, string $isbn13): Builder
    {
        $equivalents = [$isbn13];
        if (str_starts_with($isbn13, '978')) {
            $equivalents[] = self::appendIsbn10CheckDigit(substr($isbn13, 3, 9));
        }

        return $variants->whereIn(DB::raw("REPLACE(REPLACE(UPPER(book_variants.isbn), '-', ''), ' ', '')"), $equivalents);
    }

    private static function appendIsbn13CheckDigit(string $prefix): string
    {
        $sum = 0;
        foreach (str_split($prefix) as $index => $digit) {
            $sum += (int) $digit * ($index % 2 === 0 ? 1 : 3);
        }

        return $prefix.((10 - $sum % 10) % 10);
    }

    private static function appendIsbn10CheckDigit(string $prefix): string
    {
        $sum = 0;
        foreach (str_split($prefix) as $index => $digit) {
            $sum += (int) $digit * (10 - $index);
        }

        $checkDigit = (11 - $sum % 11) % 11;

        return $prefix.($checkDigit === 10 ? 'X' : (string) $checkDigit);
    }
}
