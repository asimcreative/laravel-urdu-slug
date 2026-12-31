# Changelog

All notable changes to `asimcreative/laravel-urdu-slug` are documented in this file.

The format follows [Keep a Changelog](https://keepachangelog.com/en/1.1.0/) and the project uses [Semantic Versioning](https://semver.org/).

## Unreleased

### Fixed

- A soft hyphen (U+00AD) or word joiner (U+2060) left inside an Urdu word by copy and paste split it in two, so the word list missed it and the slug was wrong. Both are now removed with the other invisible characters.

## 1.0.2 - 2026-12-21

### Fixed

- With a max length set, a numbered slug that had to be shortened to fit (for example `karachi_pakistan_ka` becoming `karachi_pakistan_2`) was not checked against existing rows and could duplicate another row's slug. Such candidates are now looked up in the table before they are used.
- A slug set by hand that has no usable characters (only emoji or symbols) is now built from the title. Before, the row was saved with an empty slug, and the next one with `-2`.
- Changing a scope column (`$urduSlugScope`), such as moving a post to another site, now checks the slug in the new scope. Before, the row kept its slug even when another row there already had it, which gave a duplicate or a unique index error.

## 1.0.1 - 2026-12-16

### Changed

- README: install instructions now add the GitHub repository as a Composer VCS repository first, because the package is not on Packagist yet.
- README: removed the Packagist version badge, which showed "not found".
- README: replaced the static "tests passing" badge with a line on how to run the tests.

## 1.0.0 - 2026-12-16

### Added

- Urdu to Latin (Roman Urdu) transliterator with a full letter table, position rules for ا، و، ی، ہ، ع and ئ, vowel marks, shadda, tanween, khari zabar and izafat.
- Normaliser for Arabic look-alike letters, decomposed letters, presentation forms and invisible joiners.
- Built-in word list of 400+ common words, Pakistani provinces and cities, months, days, names and headline vocabulary, with phrase matching and suffix lookups.
- `Slugger` service with configurable separator and word-safe maximum length.
- `Str::urduSlug()`, `Str::transliterateUrdu()`, matching Stringable macros, the `UrduSlug` facade and the `urdu_slug()` helper.
- `HasUrduSlug` Eloquent trait: unique numbered slugs, scope columns, soft-delete awareness, optional rebuild on update, cleaned manual slugs, fallback slug, `findBySlug()` and `findBySlugOrFail()`.
- Publishable config for your own words, letter overrides and defaults.
- Support for Laravel 12 and 13 on PHP 8.2+.
