<?php

declare(strict_types=1);

namespace AsimCreative\UrduSlug;

/**
 * Brings the many ways the same Urdu word can be typed down to one form.
 *
 * Urdu text in the wild mixes Urdu and Arabic code points that look the
 * same on screen (Arabic ي and Urdu ی, Arabic ك and Urdu ک, Arabic ه and
 * Urdu ہ), uses decomposed letters (ا + madda instead of آ) and contains
 * invisible joiners and direction marks. Without this step, two titles
 * that look identical would get different slugs.
 */
final class Normalizer
{
    /**
     * Single code point replacements.
     *
     * @var array<string, string>
     */
    private const REPLACE = [
        'ي' => 'ی',  // Arabic yeh
        'ى' => 'ی',  // Arabic alef maksura
        'ې' => 'ی',  // Pashto yeh
        'ك' => 'ک',  // Arabic kaf
        'ڪ' => 'ک',  // swash kaf
        'ه' => 'ہ',  // Arabic heh
        'ە' => 'ہ',  // ae
        'ۀ' => 'ۂ',  // heh with yeh above
        'ٱ' => 'ا',  // alef wasla
        'ٲ' => 'ا',
        'ٳ' => 'ا',
        'ۍ' => 'ی',
        'ێ' => 'ی',
    ];

    /**
     * Two code point sequences that have a precomposed letter.
     *
     * @var array<string, string>
     */
    private const COMPOSE = [
        "ا\u{0653}" => 'آ',   // alif + madda above
        "ا\u{0654}" => 'أ',   // alif + hamza above
        "ا\u{0655}" => 'إ',   // alif + hamza below
        "و\u{0654}" => 'ؤ',   // waw + hamza above
        "ی\u{0654}" => 'ئ',   // yeh + hamza above
        "ے\u{0654}" => 'ۓ',   // bari ye + hamza above
        "ہ\u{0654}" => 'ۂ',   // gol he + hamza above
    ];

    /**
     * Invisible characters that are dropped.
     *
     * @var list<string>
     */
    private const INVISIBLE = [
        "\u{0640}", // tatweel (kashida)
        "\u{00AD}", // soft hyphen
        "\u{2060}", // word joiner
        "\u{200B}", // zero width space
        "\u{200C}", // zero width non-joiner
        "\u{200D}", // zero width joiner
        "\u{200E}", // left-to-right mark
        "\u{200F}", // right-to-left mark
        "\u{202A}", "\u{202B}", "\u{202C}", "\u{202D}", "\u{202E}", // embeddings and overrides
        "\u{2066}", "\u{2067}", "\u{2068}", "\u{2069}", // isolates
        "\u{FEFF}", // byte order mark
        "\u{061C}", // Arabic letter mark
    ];

    public static function normalize(string $text): string
    {
        if ($text === '') {
            return '';
        }

        // Presentation forms (ﻻ, ﭘ, ﮐ ...) back to their base letters.
        if (class_exists(\Normalizer::class)) {
            $text = \Normalizer::normalize($text, \Normalizer::FORM_KC) ?: $text;
        }

        $text = str_replace(self::INVISIBLE, '', $text);
        $text = strtr($text, self::REPLACE);

        // Compose after the replacements, so Arabic heh + hamza also becomes ۂ.
        return strtr($text, self::COMPOSE);
    }
}
