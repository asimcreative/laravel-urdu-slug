<?php

declare(strict_types=1);

namespace AsimCreative\UrduSlug\Tests\Feature;

use AsimCreative\UrduSlug\Facades\UrduSlug;
use AsimCreative\UrduSlug\Slugger;
use AsimCreative\UrduSlug\Tests\TestCase;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\DataProvider;

class SlugTest extends TestCase
{
    /**
     * @return array<string, array{string, string}>
     */
    public static function titles(): array
    {
        return [
            'readme example' => ['پاکستان زندہ باد', 'pakistan-zinda-baad'],
            'news headline' => ['کراچی میں بارش، شہر کی سڑکیں زیر آب', 'karachi-mein-barish-shehar-ki-sarakein-zir-aab'],
            'mixed urdu and english' => ['Laravel 13 اور PHP 8.4 کی نئی خبریں', 'laravel-13-aur-php-84-ki-nayi-khabrein'],
            'urdu digits' => ['یوم آزادی ۱۴ اگست ۱۹۴۷', 'youm-azadi-14-august-1947'],
            'question mark and full stop' => ['کیا آپ جانتے ہیں؟', 'kya-aap-jante-hain'],
            'city phrase' => ['اسلام آباد کا موسم', 'islamabad-ka-mausam'],
            'english only' => ['Hello World!', 'hello-world'],
            'accents in the english part' => ['Café کراچی', 'cafe-karachi'],
            'arabic look-alike letters' => ['كراچي كی خبريں', 'karachi-ki-khabrein'],
            'izafat' => ['وزیرِ اعظم پاکستان', 'wazir-e-azam-pakistan'],
            'emoji are dropped' => ['🇵🇰 پاکستان 🎉', 'pakistan'],
            'extra spaces and dashes' => ['  کراچی  --  لاہور  ', 'karachi-lahore'],
        ];
    }

    #[DataProvider('titles')]
    public function test_slugs(string $title, string $expected): void
    {
        $this->assertSame($expected, app(Slugger::class)->slug($title));
    }

    public function test_plain_str_slug_for_comparison_is_unreadable(): void
    {
        // Why the package exists: the framework's slug drops the vowels Urdu leaves unwritten.
        $this->assertNotSame('pakistan-zinda-baad', Str::slug('پاکستان زندہ باد'));
    }

    public function test_str_macros(): void
    {
        $this->assertSame('pakistan-zinda-baad', Str::urduSlug('پاکستان زندہ باد'));
        $this->assertSame('pakistan_zinda_baad', Str::urduSlug('پاکستان زندہ باد', '_'));
        $this->assertSame('pakistan', Str::urduSlug('پاکستان زندہ باد', '-', 12));
        $this->assertSame('pakistan zinda baad', Str::transliterateUrdu('پاکستان زندہ باد'));
    }

    public function test_stringable_macros(): void
    {
        $this->assertSame('blog/pakistan-zinda-baad', (string) Str::of('پاکستان زندہ باد')->urduSlug()->prepend('blog/'));
        $this->assertSame('PAKISTAN ZINDA BAAD', (string) Str::of('پاکستان زندہ باد')->transliterateUrdu()->upper());
    }

    public function test_facade_and_helper(): void
    {
        $this->assertSame('karachi-lahore', UrduSlug::slug('کراچی لاہور'));
        $this->assertSame('karachi lahore', UrduSlug::transliterate('کراچی لاہور'));
        $this->assertSame('karachi-lahore', urdu_slug('کراچی لاہور'));
        $this->assertSame('karachi.lahore', urdu_slug('کراچی لاہور', '.'));
    }

    public function test_config_separator_and_max_length(): void
    {
        $slugger = $this->configure(['separator' => '_', 'max_length' => 15]);

        $this->assertSame('pakistan_zinda', $slugger->slug('پاکستان زندہ باد'));
        $this->assertSame('pakistan-zinda-baad', $slugger->slug('پاکستان زندہ باد', '-', 100));
    }

    public function test_config_words_and_letters(): void
    {
        $slugger = $this->configure([
            'words' => ['ڈیفنس' => 'defence', 'گلشن اقبال' => 'gulshan e iqbal'],
            'letters' => ['ق' => 'k'],
        ]);

        $this->assertSame('defence-karachi', $slugger->slug('ڈیفنس کراچی'));
        $this->assertSame('gulshan-e-iqbal', $slugger->slug('گلشن اقبال'));
        $this->assertSame('kdr', $slugger->slug('قدر'));
    }

    public function test_config_can_turn_the_word_list_off(): void
    {
        $this->assertSame('pakstan-znda-bad', $this->configure(['dictionary' => false])->slug('پاکستان زندہ باد'));
    }

    public function test_limit_cuts_at_a_word_boundary(): void
    {
        $this->assertSame('pakistan-zinda', Slugger::limit('pakistan-zinda-baad', 16));
        $this->assertSame('pakistan-zinda', Slugger::limit('pakistan-zinda-baad', 14));
        $this->assertSame('pakistan', Slugger::limit('pakistan-zinda-baad', 13));
        $this->assertSame('pakis', Slugger::limit('pakistan', 5));
        $this->assertSame('pakistan-zinda-baad', Slugger::limit('pakistan-zinda-baad', 0));
        $this->assertSame('ab', Slugger::limit('abcd', 2, ''));
    }

    public function test_empty_and_symbol_only_titles_give_an_empty_slug(): void
    {
        $this->assertSame('', urdu_slug(''));
        $this->assertSame('', urdu_slug('۔۔۔ ؟؟'));
    }

    public function test_the_config_file_is_publishable(): void
    {
        $this->artisan('vendor:publish', ['--tag' => 'urdu-slug-config', '--force' => true])->assertSuccessful();

        $path = config_path('urdu-slug.php');
        $this->assertFileExists($path);
        @unlink($path);
    }
}
