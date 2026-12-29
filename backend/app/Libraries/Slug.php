<?php

namespace App\Libraries;

final class Slug
{
    /** @param callable(string): bool $taken */
    public static function unique(string $text, int $maxLength, callable $taken): string
    {
        $ascii = transliterator_transliterate('Any-Latin; Latin-ASCII; Lower()', $text) ?: strtolower($text);
        $base  = trim(substr(trim((string) preg_replace('/[^a-z0-9]+/', '-', $ascii), '-'), 0, $maxLength - 8), '-') ?: 'article';
        $slug  = $base;

        for ($i = 2; $taken($slug); $i++) {
            $slug = $i < 20 ? "{$base}-{$i}" : $base . '-' . bin2hex(random_bytes(3));
        }

        return $slug;
    }
}
