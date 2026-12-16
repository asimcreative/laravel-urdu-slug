<?php

declare(strict_types=1);

namespace AsimCreative\UrduSlug\Tests\Unit;

use AsimCreative\UrduSlug\CharacterMap;
use PHPUnit\Framework\TestCase;

class CharacterMapTest extends TestCase
{
    public function test_every_letter_maps_to_lowercase_ascii(): void
    {
        foreach (CharacterMap::LETTERS as $letter => $latin) {
            $this->assertMatchesRegularExpression('/^[a-z-]*$/', $latin, "Bad value for {$letter}");
        }
    }

    public function test_the_urdu_alphabet_is_covered(): void
    {
        $alphabet = ['ا', 'آ', 'ب', 'پ', 'ت', 'ٹ', 'ث', 'ج', 'چ', 'ح', 'خ', 'د', 'ڈ', 'ذ', 'ر', 'ڑ', 'ز', 'ژ', 'س', 'ش', 'ص', 'ض', 'ط', 'ظ', 'ع', 'غ', 'ف', 'ق', 'ک', 'گ', 'ل', 'م', 'ن', 'ں', 'و', 'ہ', 'ھ', 'ء', 'ی', 'ے'];

        foreach ($alphabet as $letter) {
            $this->assertTrue(CharacterMap::isUrduLetter($letter), "Missing letter {$letter}");
        }
    }

    public function test_digits_map_to_ascii_digits(): void
    {
        $this->assertSame('0123456789', strtr('۰۱۲۳۴۵۶۷۸۹', CharacterMap::DIGITS));
        $this->assertSame('0123456789', strtr('٠١٢٣٤٥٦٧٨٩', CharacterMap::DIGITS));
    }

    public function test_marks_and_letters_are_told_apart(): void
    {
        $this->assertTrue(CharacterMap::isMark("\u{064E}"));
        $this->assertTrue(CharacterMap::isMark(CharacterMap::SHADDA));
        $this->assertTrue(CharacterMap::isMark(CharacterMap::SUKUN));
        $this->assertFalse(CharacterMap::isMark('ب'));
        $this->assertFalse(CharacterMap::isUrduLetter('b'));
    }

    public function test_vowel_letters_are_not_consonants(): void
    {
        foreach (['ا', 'و', 'ی', 'ے'] as $letter) {
            $this->assertTrue(CharacterMap::isVowelLetter($letter));
            $this->assertFalse(CharacterMap::isConsonant($letter));
        }

        $this->assertTrue(CharacterMap::isConsonant('ب'));
        $this->assertTrue(CharacterMap::isConsonant('ہ'));
    }
}
