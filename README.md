# Laravel Urdu Slug: Roman Urdu URL slugs from Urdu titles

Laravel Urdu Slug is a free, open-source package for Laravel 12 and 13 that transliterates Urdu and mixed Urdu/English titles into clean, readable Roman Urdu URL slugs: `پاکستان زندہ باد` becomes `pakistan-zinda-baad`, not `pakstan-znd-bad`. It is built by [Muhammad Asim Saleem](https://www.asimsaleem.dev).

[![CI](https://github.com/asimcreative/laravel-urdu-slug/actions/workflows/ci.yml/badge.svg)](https://github.com/asimcreative/laravel-urdu-slug/actions/workflows/ci.yml) [![Latest Version](https://img.shields.io/packagist/v/asimcreative/laravel-urdu-slug.svg)](https://packagist.org/packages/asimcreative/laravel-urdu-slug) [![Total Downloads](https://img.shields.io/packagist/dt/asimcreative/laravel-urdu-slug.svg)](https://packagist.org/packages/asimcreative/laravel-urdu-slug) [![PHP Version](https://img.shields.io/badge/PHP-8.2%2B-777BB4?style=flat-square&logo=php&logoColor=white)](https://www.php.net) [![Laravel](https://img.shields.io/badge/Laravel-12.x%20%7C%2013.x-FF2D20?style=flat-square&logo=laravel&logoColor=white)](https://laravel.com) [![License: MIT](https://img.shields.io/badge/License-MIT-00dca0?style=flat-square)](LICENSE)

```bash
composer require asimcreative/laravel-urdu-slug
```

Laravel's `Str::slug()` turns Urdu into vowel-less strings, because Urdu does not write most short vowels. This package uses a careful letter mapping with position rules, a built-in list of 400+ common words, Pakistani cities and names, and your own word overrides, so your Urdu blog, news site or shop gets URLs people can read and search engines can show.

```php
Str::urduSlug('پاکستان زندہ باد');            // "pakistan-zinda-baad"
Str::urduSlug('Laravel 13 اور PHP کی نئی خبریں'); // "laravel-13-aur-php-ki-nayi-khabrein"

class Post extends Model
{
    use HasUrduSlug; // fills a unique `slug` from `title` on save
}
```

## Contents

- [Features](#features)
- [Before and after](#before-and-after)
- [Installation](#installation)
- [Usage](#usage)
- [Model trait: unique slugs](#model-trait-unique-slugs)
- [Configuration](#configuration)
- [How the transliteration works](#how-the-transliteration-works)
- [FAQ](#faq)
- [Testing](#testing)
- [License](#license)

## Features

- `Str::urduSlug()`, `Str::transliterateUrdu()` and the same methods on `Str::of()` (Stringable)
- `UrduSlug` facade and `urdu_slug()` helper
- `HasUrduSlug` Eloquent trait: unique slugs (`-2`, `-3` ...), soft-delete aware, scoped per column (per site, per category), optional rebuild on title change, hand-written slugs kept and cleaned
- Mixed text: English words, numbers and accents (`Café` becomes `cafe`) pass through
- Urdu digits (`۱۴ اگست ۱۹۴۷`) and punctuation (`،` `۔` `؟`) handled
- Arabic look-alike letters (`ي` `ك` `ه`), decomposed letters and invisible joiners are normalised, so the same title always gives the same slug
- Vowel marks (zabar, zer, pesh, shadda, tanween, khari zabar) are used when present: `مُحَمَّد` gives `muhammad`
- Izafat: `وزیرِ اعظم` gives `wazir-e-azam`, `نظریۂ پاکستان` gives `nazriya-e-pakistan`
- Built-in word list of 400+ words: common words, Pakistani provinces and cities, months, days, names and headline vocabulary
- Your own words, phrases and letter overrides in config
- Word-safe maximum length
- Laravel 12 and 13, PHP 8.2+, no other dependencies

## Before and after

| Title | `Str::slug()` | `Str::urduSlug()` |
| :--- | :--- | :--- |
| پاکستان زندہ باد | `pakstan-znd-bad` | `pakistan-zinda-baad` |
| کراچی میں بارش، شہر کی سڑکیں زیر آب | `krachy-my-barsh-shr-ky-sky-zyr-ab` | `karachi-mein-barish-shehar-ki-sarakein-zir-aab` |
| Laravel 13 اور PHP کی نئی خبریں | `laravel-13-aor-php-ky-nyy-khbry` | `laravel-13-aur-php-ki-nayi-khabrein` |
| یوم آزادی ۱۴ اگست ۱۹۴۷ | `yom-azady-agst` | `youm-azadi-14-august-1947` |
| قائد اعظم محمد علی جناح | `kayd-aaathm-mhmd-aaly-gnah` | `quaid-e-azam-muhammad-ali-jinnah` |
| وزیرِ اعظم کا اعلان | `ozyr-aaathm-ka-aaalan` | `wazir-e-azam-ka-elaan` |
| بریانی بنانے کا آسان طریقہ | `bryany-bnan-ka-asan-tryk` | `biryani-banane-ka-aasan-tareeqa` |
| لاہور کے بہترین کھانے | `laor-k-btryn-kan` | `lahore-ke-behtareen-khanay` |
| عید الفطر مبارک | `aayd-alftr-mbark` | `eid-ul-fitr-mubarak` |
| کیا آپ جانتے ہیں؟ | `kya-ap-gant-y` | `kya-aap-jante-hain` |

Every row above is checked by the test suite or was produced by the package as it ships.

## Installation

```bash
composer require asimcreative/laravel-urdu-slug
```

The service provider and the `UrduSlug` facade are auto-discovered. To change the defaults, publish the config file:

```bash
php artisan vendor:publish --tag=urdu-slug-config
```

**Requirements:** PHP 8.2+ with `mbstring`, Laravel 12 or 13. The `intl` extension is optional; when present it also folds Arabic presentation forms.

## Usage

### Str macro

```php
use Illuminate\Support\Str;

Str::urduSlug('پاکستان زندہ باد');            // "pakistan-zinda-baad"
Str::urduSlug('پاکستان زندہ باد', '_');       // "pakistan_zinda_baad"
Str::urduSlug('پاکستان زندہ باد', '-', 15);   // "pakistan-zinda" (max 15 chars, cut at a word)

Str::transliterateUrdu('کراچی، لاہور۔');      // "karachi, lahore."
```

### Fluent strings

```php
Str::of($request->title)->urduSlug()->prepend('blog/');        // "blog/pakistan-zinda-baad"
Str::of('پاکستان زندہ باد')->transliterateUrdu()->title();      // "Pakistan Zinda Baad"
```

### Facade and helper

```php
use AsimCreative\UrduSlug\Facades\UrduSlug;

UrduSlug::slug('کراچی لاہور');           // "karachi-lahore"
UrduSlug::transliterate('کراچی لاہور');  // "karachi lahore"

urdu_slug('کراچی لاہور');                 // "karachi-lahore"
```

### Outside Laravel

The transliterator has no framework dependency:

```php
use AsimCreative\UrduSlug\Transliterator;

$t = Transliterator::make(words: ['ڈیفنس' => 'defence']);
$t->transliterate('ڈیفنس کراچی'); // "defence karachi"
```

## Model trait: unique slugs

Add a nullable `slug` column and the trait:

```php
Schema::create('posts', function (Blueprint $table) {
    $table->id();
    $table->string('title');
    $table->string('slug')->unique();
    $table->timestamps();
});
```

```php
use AsimCreative\UrduSlug\Concerns\HasUrduSlug;

class Post extends Model
{
    use HasUrduSlug;
}
```

```php
Post::create(['title' => 'کراچی کی خبریں'])->slug; // "karachi-ki-khabrein"
Post::create(['title' => 'کراچی کی خبریں'])->slug; // "karachi-ki-khabrein-2"

Post::findBySlug('karachi-ki-khabrein');          // ?Post
Post::findBySlugOrFail('karachi-ki-khabrein');    // Post or 404
```

What the trait does when a model is saved:

| Situation | Result |
| :--- | :--- |
| Slug is empty | Built from the title and made unique |
| You set the slug yourself | Kept, but cleaned (`My Post!` becomes `my-post`, Urdu is transliterated) and made unique. A slug of only symbols or emoji counts as empty |
| Title changes on update | Slug stays the same (links keep working), unless `$urduSlugOnUpdate = true` |
| You set the slug to `null` | Rebuilt from the current title |
| The row moves to another scope (`site_id` changes) | Kept, unless another row there already uses it; then it gets a number |
| Title gives an empty slug (only emoji, say) | The `fallback` from config: `untitled`, `untitled-2` ... |
| Another row was soft-deleted with that slug | Still counted as taken, so restoring it never clashes |

### Options

Set any of these properties on the model:

```php
class Article extends Model
{
    use HasUrduSlug;

    protected string|array $urduSlugFrom = ['title', 'city']; // column(s) joined with a space
    protected string $urduSlugColumn = 'url_slug';            // default "slug"
    protected array $urduSlugScope = ['site_id'];             // unique per site
    protected bool $urduSlugOnUpdate = true;                  // follow title changes
    protected ?string $urduSlugSeparator = '-';               // default from config
    protected ?int $urduSlugMaxLength = 80;                   // numbered suffix still fits
}
```

For a custom source, override `urduSlugSourceText()`:

```php
public function urduSlugSourceText(): string
{
    return $this->category->name.' '.$this->title;
}
```

To use slugs in route model binding, set the route key on the model as usual:

```php
public function getRouteKeyName(): string
{
    return 'slug';
}
```

## Configuration

`config/urdu-slug.php`:

```php
return [
    'separator'  => '-',
    'max_length' => null,      // e.g. 80; cut at the last whole word
    'dictionary' => true,      // built-in word list on or off
    'words' => [               // your spellings win over the built-in list
        'ڈیفنس' => 'defence',
        'گلشن اقبال' => 'gulshan e iqbal', // keys with a space are phrases
    ],
    'letters' => [             // fixed value for a letter, any position
        // 'ق' => 'k',
    ],
    'fallback' => 'untitled',  // trait only: when the title gives no slug
];
```

Words are matched after normalisation and without vowel marks, so one entry covers `كراچي`, `کراچی` and `کَراچی`.

## How the transliteration works

1. **Normalise.** Arabic look-alikes become Urdu letters (`ي` to `ی`, `ك` to `ک`, `ه` to `ہ`), decomposed letters are joined (`ا` + madda to `آ`), and tatweel, zero-width joiners, soft hyphens and direction marks are removed. Urdu digits become `0-9`; `،` `۔` `؟` become `, . ?`.
2. **Phrases.** Multi-word entries such as `اسلام آباد` (`islamabad`) and `ڈیرہ غازی خان` are replaced first, whole words only.
3. **Words.** Each Urdu word is looked up in your words and the built-in list. If it is not there, common endings are tried on the stem: `پاکستانی` = `pakistan` + `i`, `کتابوں` = `kitab` + `on`, `کتابیں` = `kitab` + `ein`.
4. **Letters.** Unknown words are spelled letter by letter. Letters that can be a vowel or a consonant follow position rules:

| Letter | Rule | Example |
| :--- | :--- | :--- |
| ا | `a`; silent when it only carries a mark | `آواز` aawaz, `فوراً` foran |
| و | `w` at the start or next to alif, `o` between consonants | `خواب` khwab, `دوست` dost |
| ی | `y` at the start or before a vowel, `i` at the end or between consonants | `پیار` pyar, `کراچی` krachi |
| ہ | `a` at the end after a consonant, `h` elsewhere | `زندہ` znda, `شاہ` shah |
| ھ | aspiration, joined to the letter before | `بھائی` bhai |
| ع | `a`, silent next to alif | `علی` ali |
| ئ | `y` before ے, silent before ی and و, `i` elsewhere | `گئے` gye, `کوئی` koi, `قائد` qaid |

5. **Slug.** The Latin text goes through Laravel's `Str::slug()`, which lowercases it, folds accents and joins words with the separator.

The letter rules give a readable skeleton, but they cannot know unwritten short vowels: `زندہ` alone spells `znda`. That is what the word list is for. If your site has its own vocabulary, add it under `words`.

## FAQ

### Is Laravel Urdu Slug free?

Yes. It is open source under the MIT License and installs from Packagist with `composer require asimcreative/laravel-urdu-slug`.

### Which Laravel and PHP versions are supported?

Laravel 12 and 13 on PHP 8.2 or newer with `mbstring` (`intl` is optional). CI runs the tests on PHP 8.2, 8.3 and 8.4 with Laravel 12, on PHP 8.3 and 8.4 with Laravel 13, and once with the lowest allowed dependency versions.

### Why not just use `Str::slug()`?

It has no idea about Urdu: it drops the vowels Urdu leaves unwritten, maps `ی` to `y` everywhere and `ج` to `g` in some cases. `پاکستان زندہ باد` becomes `pakstan-znd-bad`.

### Why not keep Urdu in the URL?

You can, but Urdu URLs are percent-encoded when copied (`%D9%BE%D8%A7...`), break in some email clients and chat apps, and are hard to type. Roman Urdu slugs are what people search with and share.

### Which spelling system is used?

The one people type in Pakistan (Roman Urdu), not an academic scheme. `ش` is `sh`, `خ` is `kh`, and `ث س ص` are all `s`. Where Roman Urdu has more than one spelling (`bohat` / `bahut`), the list uses the most common one in Pakistani media. Override any word in config.

### Will changing the word list change my existing slugs?

No. Slugs are stored when a model is created and are not rebuilt on update unless you turn `$urduSlugOnUpdate` on.

### Does it handle Arabic, Persian or Sindhi text?

It normalises Arabic and Persian letters to their Urdu forms, so most Persian titles come out readable too. The rules and word list are tuned for Urdu.

### Is it fast?

It is plain string work with no database or network calls. The word list is loaded once per process.

## Testing

```bash
composer install
composer test
```

The tests cover the letter table, normalisation, position rules, vowel marks, izafat, phrases, suffixes, the macros, config options and the model trait (numbering, scopes, soft deletes, manual slugs, fallbacks).

## Related

- [laravel-pakistan-rules](https://github.com/asimcreative/laravel-pakistan-rules): validation rules for CNIC, Pakistani mobile numbers, IBAN and NTN.
- [pakistan-cities](https://github.com/asimcreative/pakistan-cities): Pakistani cities and provinces as data.

## Contributing

Spelling suggestions for the word list are very welcome. Please open an issue or pull request with the Urdu word, the spelling you expect and a test.

## License

Released under the [MIT License](LICENSE).

Built by [Asim Saleem](https://www.asimsaleem.dev).
