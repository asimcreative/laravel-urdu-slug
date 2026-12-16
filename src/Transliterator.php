<?php

declare(strict_types=1);

namespace AsimCreative\UrduSlug;

/**
 * Turns Urdu text into Latin (Roman Urdu) text.
 *
 * Each Urdu word is looked up in the dictionary first (whole word, then
 * stem + common suffix). Words that are not found are transliterated
 * letter by letter with position rules for the letters that can be a
 * vowel or a consonant (ا، و، ی، ہ، ع، ئ). Latin text, numbers and
 * symbols pass through untouched, so mixed titles work.
 */
final class Transliterator
{
    /**
     * A run of Urdu letters and vowel marks, i.e. one Urdu word.
     */
    private const WORD_PATTERN = '/[\x{0610}-\x{061A}\x{0620}-\x{065F}\x{0670}-\x{06D3}]+/u';

    /**
     * Endings tried when a word is not in the dictionary but its stem is:
     * پاکستانی = پاکستان + ی, شہروں = شہر + وں.
     *
     * @var array<string, string>
     */
    private const SUFFIXES = [
        'یوں' => 'iyon',
        'وں' => 'on',
        'یں' => 'ein',
        'ی' => 'i',
        'ے' => 'e',
    ];

    /** @var array<string, string> */
    private array $words = [];

    /** @var array<string, string> */
    private array $phrases = [];

    private ?string $phrasePattern = null;

    /**
     * @param  array<string, string>  $words  Whole-word (or phrase) spellings, Urdu => Latin. Checked before the letter rules.
     * @param  array<string, string>  $letters  Fixed overrides for single letters, Urdu => Latin.
     */
    public function __construct(array $words = [], private readonly array $letters = [])
    {
        foreach ($words as $urdu => $latin) {
            $key = trim((string) preg_replace('/\s+/u', ' ', self::stripMarks(Normalizer::normalize((string) $urdu))));

            if ($key === '') {
                continue;
            }

            if (str_contains($key, ' ')) {
                $this->phrases[$key] = (string) $latin;
            } else {
                $this->words[$key] = (string) $latin;
            }
        }

        if ($this->phrases !== []) {
            $keys = array_keys($this->phrases);
            usort($keys, static fn (string $a, string $b): int => mb_strlen($b) <=> mb_strlen($a));

            $alternatives = implode('|', array_map(
                static fn (string $key): string => str_replace(' ', '\\s+', preg_quote($key, '/')),
                $keys,
            ));

            $this->phrasePattern = '/(?<![\x{0620}-\x{06D3}])(?:'.$alternatives.')(?![\x{0620}-\x{06D3}])/u';
        }
    }

    /**
     * A transliterator with the built-in word list plus your own words.
     *
     * @param  array<string, string>  $words  Your words; they win over the built-in list.
     * @param  array<string, string>  $letters
     */
    public static function make(array $words = [], bool $dictionary = true, array $letters = []): self
    {
        $builtIn = $dictionary ? self::dictionary() : [];

        return new self(array_merge($builtIn, $words), $letters);
    }

    /**
     * The built-in word list.
     *
     * @return array<string, string>
     */
    public static function dictionary(): array
    {
        static $words;

        return $words ??= require dirname(__DIR__).'/resources/dictionary.php';
    }

    public function transliterate(string $text): string
    {
        $text = Normalizer::normalize($text);
        $text = strtr($text, CharacterMap::DIGITS + CharacterMap::PUNCTUATION);

        if ($this->phrasePattern !== null) {
            $text = (string) preg_replace_callback(
                $this->phrasePattern,
                fn (array $match): string => $this->phrases[preg_replace('/\s+/u', ' ', $match[0])] ?? $match[0],
                $text,
            );
        }

        return (string) preg_replace_callback(
            self::WORD_PATTERN,
            fn (array $match): string => $this->word($match[0]),
            $text,
        );
    }

    /**
     * Transliterate a single, already normalised Urdu word.
     */
    public function word(string $word): string
    {
        $bare = self::stripMarks($word);

        if ($bare === '') {
            return '';
        }

        $found = $this->lookup($bare);

        if ($found === null) {
            return $this->spell($word);
        }

        // Izafat written with a zer on the last letter: وزیرِ اعظم = wazir-e azam.
        if (preg_match('/\x{0650}[\x{0651}\x{0652}]*$/u', $word) === 1 && ! str_ends_with($found, '-e')) {
            $found .= '-e';
        }

        return $found;
    }

    /**
     * Find a word in the word list, directly or as stem + common ending.
     */
    private function lookup(string $bare): ?string
    {
        if (isset($this->words[$bare])) {
            return $this->words[$bare];
        }

        // Izafat written with he-hamza: نظریۂ = nazriya-e.
        if (str_ends_with($bare, 'ۂ')) {
            $stem = mb_substr($bare, 0, -1).'ہ';

            if (isset($this->words[$stem])) {
                return $this->words[$stem].'-e';
            }
        }

        foreach (self::SUFFIXES as $suffix => $latin) {
            if (! str_ends_with($bare, $suffix)) {
                continue;
            }

            $stem = mb_substr($bare, 0, -mb_strlen($suffix));

            if (mb_strlen($stem) > 1 && isset($this->words[$stem])) {
                return $this->words[$stem].$latin;
            }
        }

        return null;
    }

    /**
     * Letter-by-letter transliteration with position rules.
     */
    public function spell(string $word): string
    {
        $units = self::units($word);
        $count = count($units);
        $out = '';

        foreach ($units as $i => [$letter, $marks]) {
            $prev = $units[$i - 1][0] ?? null;
            $next = $units[$i + 1][0] ?? null;
            $prevMarks = $units[$i - 1][1] ?? [];
            $isLast = $i === $count - 1;

            $vowel = self::vowelOf($marks);
            $value = $this->letterValue($letter, $marks, $prev, $next, $vowel, $isLast, $i === 0, $prevMarks);

            if (in_array(CharacterMap::SHADDA, $marks, true) && strlen($value) === 1) {
                $value .= $value;
            }

            // Izafat: a zer on the last letter of a word reads as "-e" (وزیرِ اعظم).
            if ($vowel === 'i' && $isLast && $count > 1 && CharacterMap::isConsonant($letter)) {
                $out .= $value.'-e';

                continue;
            }

            $out .= $value.($vowel ?? '');
        }

        return $out;
    }

    /**
     * The Latin value of one letter, given its neighbours.
     *
     * @param  list<string>  $marks
     * @param  list<string>  $prevMarks
     */
    private function letterValue(
        string $letter,
        array $marks,
        ?string $prev,
        ?string $next,
        ?string &$vowel,
        bool $isLast,
        bool $isFirst,
        array $prevMarks,
    ): string {
        if (isset($this->letters[$letter])) {
            return $this->letters[$letter];
        }

        $prevVowel = self::vowelOf($prevMarks);
        $khariZabar = in_array("\u{0670}", $marks, true);

        switch ($letter) {
            case 'ا':
                // Alif carrying a tanween is silent: فوراً = foran.
                if ($vowel === 'an') {
                    return '';
                }
                // Alif at the start only carries the vowel mark, if any: اِس = is.
                if ($isFirst && $vowel !== null) {
                    return '';
                }
                // Long a after a zabar is already written: کِتَاب = kitab.
                if ($prevVowel === 'a') {
                    return '';
                }

                return 'a';

            case 'و':
                if ($khariZabar) {
                    // Khari zabar on waw reads as a: زکوٰۃ = zakat.
                    $vowel = null;

                    return 'a';
                }
                if ($vowel !== null) {
                    // وَ / وُ / وِ: a consonant with its own vowel.
                    return 'w';
                }
                if ($isFirst || $next === 'ا' || $next === 'آ' || $prev === 'ا' || $prev === 'آ') {
                    return 'w';
                }
                if ($prevVowel === 'u') {
                    return '';
                }

                return 'o';

            case 'ی':
                if ($khariZabar) {
                    // Khari zabar on ye: موسیٰ = musa.
                    $vowel = null;

                    return 'a';
                }
                if ($isFirst || $vowel !== null) {
                    return 'y';
                }
                if ($isLast) {
                    return 'i';
                }
                if ($next === 'ا' || $next === 'آ' || $next === 'و' || $next === 'ؤ') {
                    return 'y';
                }
                if ($prev === 'ا' || $prev === 'آ' || $prev === 'و') {
                    return 'y';
                }
                if ($next === 'ں') {
                    return 'ei';
                }
                if ($prevVowel === 'i') {
                    return '';
                }

                return 'i';

            case 'ہ':
                // Final he after a consonant is a vowel: زندہ = zinda.
                if ($isLast && ! $isFirst && $prev !== null && ! CharacterMap::isVowelLetter($prev) && $vowel === null) {
                    return 'a';
                }

                return 'h';

            case 'ۂ':
                return $isLast ? 'a-e' : 'a';

            case 'ع':
                if ($vowel !== null) {
                    return '';
                }
                if ($next === 'ا' || $next === 'آ' || $prev === 'ا' || $prev === 'آ') {
                    return '';
                }
                if ($isLast && $prev !== null && CharacterMap::isVowelLetter($prev)) {
                    return '';
                }

                return 'a';

            case 'ئ':
                if ($next === 'ے' || $next === 'ۓ') {
                    return 'y';
                }
                if ($next === null || $next === 'ی' || $next === 'و' || $next === 'ا') {
                    return '';
                }

                return 'i';
        }

        return CharacterMap::LETTERS[$letter] ?? '';
    }

    /**
     * Split a word into [letter, marks[]] pairs.
     *
     * @return list<array{0: string, 1: list<string>}>
     */
    private static function units(string $word): array
    {
        $units = [];

        foreach (mb_str_split($word) as $char) {
            if (CharacterMap::isMark($char)) {
                if ($units !== []) {
                    $units[count($units) - 1][1][] = $char;
                }

                continue;
            }

            if (! CharacterMap::isUrduLetter($char)) {
                continue;
            }

            $units[] = [$char, []];
        }

        return $units;
    }

    /**
     * The short vowel written by the marks on a letter, if any.
     *
     * @param  list<string>  $marks
     */
    private static function vowelOf(array $marks): ?string
    {
        foreach ($marks as $mark) {
            if (isset(CharacterMap::VOWEL_MARKS[$mark])) {
                return CharacterMap::VOWEL_MARKS[$mark];
            }
        }

        return null;
    }

    /**
     * Remove vowel marks, so words match the dictionary with or without them.
     */
    public static function stripMarks(string $word): string
    {
        return (string) preg_replace('/[\x{0610}-\x{061A}\x{064B}-\x{065F}\x{0670}]/u', '', $word);
    }
}
