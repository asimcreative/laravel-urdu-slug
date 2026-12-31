<?php

declare(strict_types=1);

namespace AsimCreative\UrduSlug\Tests\Unit;

use AsimCreative\UrduSlug\Normalizer;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class NormalizerTest extends TestCase
{
    /**
     * @return array<string, array{string, string}>
     */
    public static function lookAlikes(): array
    {
        return [
            'arabic yeh' => ["\u{064A}", 'ی'],
            'alef maksura' => ["\u{0649}", 'ی'],
            'arabic kaf' => ["\u{0643}", 'ک'],
            'arabic heh' => ["\u{0647}", 'ہ'],
            'alef wasla' => ["\u{0671}", 'ا'],
            'karachi typed with arabic letters' => ['كراچي', 'کراچی'],
        ];
    }

    #[DataProvider('lookAlikes')]
    public function test_arabic_look_alikes_become_urdu_letters(string $input, string $expected): void
    {
        $this->assertSame($expected, Normalizer::normalize($input));
    }

    public function test_decomposed_alif_madda_is_composed(): void
    {
        $this->assertSame('آج', Normalizer::normalize("ا\u{0653}ج"));
    }

    public function test_he_with_hamza_above_is_composed(): void
    {
        $this->assertSame('نظریۂ', Normalizer::normalize("نظریہ\u{0654}"));
        $this->assertSame('نظریۂ', Normalizer::normalize("نظريه\u{0654}"));
    }

    public function test_invisible_characters_are_removed(): void
    {
        $text = "\u{FEFF}\u{200F}پا\u{200C}کس\u{0640}تان\u{200D}\u{200E}";

        $this->assertSame('پاکستان', Normalizer::normalize($text));
    }

    public function test_soft_hyphen_and_word_joiner_do_not_split_a_word(): void
    {
        // Left behind by copying from web pages and word processors.
        $this->assertSame('پاکستان', Normalizer::normalize("پاک\u{00AD}ستان"));
        $this->assertSame('پاکستان', Normalizer::normalize("\u{2060}پاکس\u{2060}تان"));
    }

    public function test_presentation_forms_become_base_letters(): void
    {
        if (! class_exists(\Normalizer::class)) {
            $this->markTestSkipped('The intl extension is not installed.');
        }

        // ﭘ (U+FB58) is the initial form of پ.
        $this->assertSame('پ', Normalizer::normalize("\u{FB58}"));
    }

    public function test_empty_and_latin_text_are_unchanged(): void
    {
        $this->assertSame('', Normalizer::normalize(''));
        $this->assertSame('Laravel 13', Normalizer::normalize('Laravel 13'));
    }
}
