<?php

declare(strict_types=1);

namespace AsimCreative\UrduSlug;

/**
 * The letter-by-letter mapping table used when a word is not in the
 * dictionary. It follows the spelling most Pakistani sites use in URLs
 * (Roman Urdu), not an academic transliteration scheme, so ش is "sh",
 * خ is "kh" and ث, س and ص all become "s".
 *
 * Letters whose sound depends on their position (ا، و، ی، ہ، ع، ئ) are
 * listed here with their default value and refined by the Transliterator.
 */
final class CharacterMap
{
    /**
     * Consonants and letters with a fixed value.
     *
     * @var array<string, string>
     */
    public const LETTERS = [
        'آ' => 'aa',  // alif madda
        'ا' => 'a',   // alif
        'ب' => 'b',
        'پ' => 'p',
        'ت' => 't',
        'ٹ' => 't',   // retroflex te
        'ث' => 's',
        'ج' => 'j',
        'چ' => 'ch',
        'ح' => 'h',
        'خ' => 'kh',
        'د' => 'd',
        'ڈ' => 'd',   // retroflex dal
        'ذ' => 'z',
        'ر' => 'r',
        'ڑ' => 'r',   // retroflex re
        'ز' => 'z',
        'ژ' => 'zh',
        'س' => 's',
        'ش' => 'sh',
        'ص' => 's',
        'ض' => 'z',
        'ط' => 't',
        'ظ' => 'z',
        'ع' => 'a',   // ain: refined by position
        'غ' => 'gh',
        'ف' => 'f',
        'ق' => 'q',
        'ک' => 'k',
        'گ' => 'g',
        'ل' => 'l',
        'م' => 'm',
        'ن' => 'n',
        'ں' => 'n',   // noon ghunna (nasal)
        'و' => 'o',   // waw: refined by position
        'ہ' => 'h',   // gol he: refined by position
        'ھ' => 'h',   // do-chashmi he (aspiration: بھ = bh)
        'ۂ' => 'a-e', // he with hamza, izafat: نظریۂ پاکستان
        'ی' => 'i',   // choti ye: refined by position
        'ے' => 'e',   // bari ye
        'ۓ' => 'e',   // bari ye with hamza
        'ئ' => '',    // hamza seat: refined by position
        'ء' => '',    // hamza
        'ؤ' => 'o',   // waw with hamza: گاؤں
        'ۃ' => 't',   // ta marbuta goal: زکوٰۃ
        'ة' => 't',   // Arabic ta marbuta
        'أ' => 'a',
        'إ' => 'i',
    ];

    /**
     * Short vowel marks (harakat). Most Urdu text is written without
     * them; when they are present they make the result exact.
     *
     * @var array<string, string>
     */
    public const VOWEL_MARKS = [
        "\u{064E}" => 'a',  // zabar (fatha)
        "\u{0650}" => 'i',  // zer (kasra)
        "\u{064F}" => 'u',  // pesh (damma)
        "\u{064B}" => 'an', // do zabar (tanween): فوراً
        "\u{064D}" => 'in', // do zer
        "\u{064C}" => 'un', // do pesh
        "\u{0670}" => 'a',  // khari zabar (superscript alif): موسیٰ
        "\u{0656}" => 'i',  // khari zer (subscript alif)
        "\u{0657}" => 'u',  // ulta pesh
    ];

    /** Doubles the consonant it sits on: مُحَمَّد. */
    public const SHADDA = "\u{0651}";

    /** Marks a consonant with no vowel. */
    public const SUKUN = "\u{0652}";

    /**
     * Marks that carry no sound of their own in a slug.
     *
     * @var list<string>
     */
    public const SILENT_MARKS = [
        "\u{0652}", // sukun (jazm)
        "\u{0653}", // madda above (when not attached to alif)
        "\u{0654}", // hamza above
        "\u{0655}", // hamza below
        "\u{0658}", // noon ghunna mark
        "\u{0610}", "\u{0611}", "\u{0612}", "\u{0613}", "\u{0614}", // honorific signs
        "\u{0615}", "\u{0616}", "\u{0617}", "\u{0618}", "\u{0619}", "\u{061A}",
    ];

    /**
     * Extended Arabic-Indic (Urdu) and Arabic-Indic digits.
     *
     * @var array<string, string>
     */
    public const DIGITS = [
        '۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4',
        '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
        '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4',
        '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
    ];

    /**
     * Urdu punctuation and its Latin equivalent.
     *
     * @var array<string, string>
     */
    public const PUNCTUATION = [
        '۔' => '.',  // full stop
        '،' => ',',  // comma
        '؛' => ';',  // semicolon
        '؟' => '?',  // question mark
        '٪' => '%',  // percent
        '٫' => '.',  // decimal separator
        '٬' => ',',  // thousands separator
        '﴾' => '(',
        '﴿' => ')',
        '«' => '"',
        '»' => '"',
    ];

    /**
     * Letters that already carry a vowel sound in the Latin output.
     *
     * @var list<string>
     */
    public const VOWEL_LETTERS = ['ا', 'آ', 'و', 'ی', 'ے', 'ۓ', 'ؤ', 'ع', 'ئ', 'ء', 'أ', 'إ'];

    /**
     * Every character the transliterator understands as part of an Urdu word.
     */
    public static function isUrduLetter(string $char): bool
    {
        return isset(self::LETTERS[$char]);
    }

    public static function isMark(string $char): bool
    {
        return isset(self::VOWEL_MARKS[$char])
            || $char === self::SHADDA
            || in_array($char, self::SILENT_MARKS, true);
    }

    public static function isVowelLetter(string $char): bool
    {
        return in_array($char, self::VOWEL_LETTERS, true);
    }

    public static function isConsonant(string $char): bool
    {
        return self::isUrduLetter($char) && ! self::isVowelLetter($char);
    }
}
