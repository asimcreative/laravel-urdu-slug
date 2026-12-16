<?php

declare(strict_types=1);

namespace AsimCreative\UrduSlug;

use Illuminate\Support\Str;

/**
 * Builds URL slugs from Urdu, English or mixed titles.
 */
class Slugger
{
    public function __construct(
        private readonly Transliterator $transliterator,
        private readonly string $separator = '-',
        private readonly ?int $maxLength = null,
    ) {}

    /**
     * Urdu text to readable Latin text. Latin text passes through as it is.
     */
    public function transliterate(string $text): string
    {
        return $this->transliterator->transliterate($text);
    }

    /**
     * A lowercase, URL-safe slug: "پاکستان زندہ باد" => "pakistan-zinda-baad".
     */
    public function slug(string $text, ?string $separator = null, ?int $maxLength = null): string
    {
        $separator ??= $this->separator;
        $maxLength ??= $this->maxLength;

        $latin = $this->transliterator->transliterate($text);

        // Str::slug folds accents in the Latin part (café => cafe) and drops
        // anything that is still not a letter or number.
        $slug = Str::slug($latin, $separator, 'en');

        return $maxLength !== null ? self::limit($slug, $maxLength, $separator) : $slug;
    }

    /**
     * Shorten a slug to at most $maxLength characters, cutting at a
     * separator where possible so no word is left half-written.
     */
    public static function limit(string $slug, int $maxLength, string $separator = '-'): string
    {
        if ($maxLength < 1 || strlen($slug) <= $maxLength) {
            return $slug;
        }

        $cut = substr($slug, 0, $maxLength);

        if ($separator !== '' && substr($slug, $maxLength, strlen($separator)) !== $separator) {
            $last = strrpos($cut, $separator);

            if ($last !== false && $last > 0) {
                $cut = substr($cut, 0, $last);
            }
        }

        return $separator === '' ? $cut : rtrim($cut, $separator);
    }

    public function separator(): string
    {
        return $this->separator;
    }

    public function maxLength(): ?int
    {
        return $this->maxLength;
    }

    public function transliterator(): Transliterator
    {
        return $this->transliterator;
    }
}
