<?php

declare(strict_types=1);

namespace AsimCreative\UrduSlug\Tests\Unit;

use AsimCreative\UrduSlug\Transliterator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class TransliteratorTest extends TestCase
{
    /**
     * Letter-by-letter rules, with the word list switched off.
     *
     * @return array<string, array{string, string}>
     */
    public static function spelledWords(): array
    {
        return [
            'plain consonants and alif' => ['پاکستان', 'pakstan'],
            'digraph letters' => ['شخص', 'shkhs'],
            'alif madda at the start' => ['آج', 'aaj'],
            'waw at the start is w' => ['وطن', 'wtn'],
            'waw between consonants is o' => ['دوست', 'dost'],
            'waw before alif is w' => ['آواز', 'aawaz'],
            'khwa' => ['خواب', 'khwab'],
            'ye before alif is y' => ['پیار', 'pyar'],
            'ye at the end is i' => ['کراچی', 'krachi'],
            'ye at the start is y' => ['یار', 'yar'],
            'ye after alif is y' => ['آیا', 'aaya'],
            'bari ye' => ['سے', 'se'],
            'final he after a consonant is a' => ['زندہ', 'znda'],
            'final he after alif is h' => ['شاہ', 'shah'],
            'he inside a word is h' => ['شہر', 'shhr'],
            'do chashmi he aspirates' => ['بھائی', 'bhai'],
            'noon ghunna' => ['ماں', 'man'],
            'ain at the start' => ['علی', 'ali'],
            'ain next to alif is silent' => ['عام', 'am'],
            'hamza seat before ye' => ['کوئی', 'koi'],
            'hamza seat before bari ye' => ['گئے', 'gye'],
            'hamza seat between letters' => ['قائد', 'qaid'],
            'final hamza' => ['ابتداء', 'abtda'],
            'retroflex letters' => ['ٹڈڑ', 'tdr'],
        ];
    }

    #[DataProvider('spelledWords')]
    public function test_letter_rules(string $urdu, string $latin): void
    {
        $this->assertSame($latin, (new Transliterator)->transliterate($urdu));
    }

    /**
     * Vowel marks make the result exact.
     *
     * @return array<string, array{string, string}>
     */
    public static function markedWords(): array
    {
        return [
            'zabar, zer and pesh' => ['مُحَمَّد', 'muhammad'],
            'long a after zabar is not doubled' => ['کِتَاب', 'kitab'],
            'alif at the start takes its mark' => ['اِس', 'is'],
            'tanween on alif' => ['فوراً', 'foran'],
            'khari zabar on waw' => ['زَکوٰۃ', 'zakat'],
            'khari zabar on ye' => ['موسیٰ', 'mosa'],
            'waw with its own vowel is w' => ['جَوَاب', 'jawab'],
            'pesh then waw is one u' => ['دُور', 'dur'],
            'zer then ye is one i' => ['تِیر', 'tir'],
            'sukun is silent' => ['صَبْر', 'sabr'],
        ];
    }

    #[DataProvider('markedWords')]
    public function test_vowel_marks(string $urdu, string $latin): void
    {
        $this->assertSame($latin, (new Transliterator)->transliterate($urdu));
    }

    public function test_shadda_doubles_a_single_letter_consonant(): void
    {
        $this->assertSame('amma', (new Transliterator)->spell("اَمّ\u{064E}"));
        $this->assertSame('ch', (new Transliterator)->spell("چ\u{0651}"));
    }

    public function test_izafat_with_zer(): void
    {
        $this->assertSame('wzir-e azm', (new Transliterator)->transliterate('وزیرِ اعظم'));
        $this->assertSame('wazir-e azam', Transliterator::make()->transliterate('وزیرِ اعظم'));
    }

    public function test_izafat_with_he_hamza(): void
    {
        $this->assertSame('nzria-e pakstan', (new Transliterator)->transliterate('نظریۂ پاکستان'));
        $this->assertSame('nazriya-e pakistan', Transliterator::make()->transliterate('نظریۂ پاکستان'));
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function dictionaryWords(): array
    {
        return [
            'the classic' => ['پاکستان زندہ باد', 'pakistan zinda baad'],
            'cities' => ['کراچی لاہور پشاور کوئٹہ', 'karachi lahore peshawar quetta'],
            'phrase' => ['اسلام آباد', 'islamabad'],
            'phrase with extra spaces' => ['اسلام   آباد', 'islamabad'],
            'long phrase wins' => ['ڈیرہ غازی خان', 'dera ghazi khan'],
            'phrase in a sentence' => ['قائد اعظم محمد علی جناح', 'quaid-e-azam muhammad ali jinnah'],
            'small words' => ['یہ اور وہ', 'yeh aur woh'],
            'months' => ['۱۴ اگست', '14 august'],
            'words with marks still match' => ['پَاکِسْتَان', 'pakistan'],
            'arabic letters still match' => ['كراچي', 'karachi'],
            'stem plus ye' => ['پاکستانی', 'pakistani'],
            'stem plus plural on' => ['کتابوں', 'kitabon'],
            'stem plus iyon' => ['پاکستانیوں', 'pakistaniyon'],
            'stem plus ein' => ['کتابیں', 'kitabein'],
            'eid ul fitr' => ['عید الفطر مبارک', 'eid ul fitr mubarak'],
        ];
    }

    #[DataProvider('dictionaryWords')]
    public function test_word_list(string $urdu, string $latin): void
    {
        $this->assertSame($latin, Transliterator::make()->transliterate($urdu));
    }

    public function test_phrases_only_match_whole_words(): void
    {
        // "اسلام آبادی" is not the phrase "اسلام آباد", so each word is looked up alone.
        $this->assertSame('islam abadi', Transliterator::make()->transliterate('اسلام آبادی'));
    }

    public function test_latin_text_digits_and_punctuation_pass_through(): void
    {
        $t = Transliterator::make();

        $this->assertSame('Laravel 13 aur PHP 8.4', $t->transliterate('Laravel 13 اور PHP 8.4'));
        $this->assertSame('2026', $t->transliterate('۲۰۲۶'));
        $this->assertSame('kya?', $t->transliterate('کیا؟'));
        $this->assertSame('karachi, lahore.', $t->transliterate('کراچی، لاہور۔'));
        $this->assertSame('50%', $t->transliterate('۵۰٪'));
    }

    public function test_custom_words_win_over_the_built_in_list(): void
    {
        $t = Transliterator::make(['کراچی' => 'khi', 'گلشن اقبال' => 'gulshan e iqbal']);

        $this->assertSame('khi', $t->transliterate('کراچی'));
        $this->assertSame('gulshan e iqbal', $t->transliterate('گلشن اقبال'));
    }

    public function test_the_built_in_list_can_be_switched_off(): void
    {
        $this->assertSame('zndh', Transliterator::make([], false, ['ہ' => 'h'])->transliterate('زندہ'));
        $this->assertSame('znda', Transliterator::make([], false)->transliterate('زندہ'));
    }

    public function test_letter_overrides_apply_in_every_position(): void
    {
        $t = Transliterator::make([], false, ['ق' => 'k', 'و' => 'w']);

        $this->assertSame('kwm', $t->transliterate('قوم'));
    }

    public function test_dictionary_is_a_clean_word_list(): void
    {
        foreach (Transliterator::dictionary() as $urdu => $latin) {
            $this->assertNotSame('', trim($urdu));
            $this->assertMatchesRegularExpression('/^[a-z][a-z -]*$/', $latin, "Bad spelling for {$urdu}");
        }

        $this->assertGreaterThan(300, count(Transliterator::dictionary()));
    }

    public function test_empty_input(): void
    {
        $this->assertSame('', Transliterator::make()->transliterate(''));
        $this->assertSame('', Transliterator::make()->word("\u{064E}"));
    }
}
