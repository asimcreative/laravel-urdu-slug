<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Separator
    |--------------------------------------------------------------------------
    |
    | Placed between words in the slug. Each call can still pass its own.
    |
    */

    'separator' => '-',

    /*
    |--------------------------------------------------------------------------
    | Maximum length
    |--------------------------------------------------------------------------
    |
    | Longer slugs are cut at the last full word that fits. Null means no
    | limit. Search engines show roughly the first 60-75 characters of a URL.
    |
    */

    'max_length' => null,

    /*
    |--------------------------------------------------------------------------
    | Built-in word list
    |--------------------------------------------------------------------------
    |
    | The package ships a list of common words, Pakistani places, names and
    | months with their usual Roman Urdu spelling (زندہ => zinda). Turn it
    | off to get a strict letter-by-letter transliteration instead.
    |
    */

    'dictionary' => true,

    /*
    |--------------------------------------------------------------------------
    | Your own words
    |--------------------------------------------------------------------------
    |
    | Urdu => Latin. These win over the built-in list. Use them for brand
    | names, people and places your site writes about. Keys with a space
    | are matched as a phrase.
    |
    */

    'words' => [
        // 'ڈیفنس' => 'defence',
        // 'گلشن اقبال' => 'gulshan e iqbal',
    ],

    /*
    |--------------------------------------------------------------------------
    | Letter overrides
    |--------------------------------------------------------------------------
    |
    | Fixed Latin values for single letters, used by the letter-by-letter
    | rules. A letter listed here always gets this value, whatever its
    | position in the word. Example: 'ق' => 'k'.
    |
    */

    'letters' => [],

    /*
    |--------------------------------------------------------------------------
    | Fallback slug
    |--------------------------------------------------------------------------
    |
    | Used by the HasUrduSlug model trait when the title gives an empty slug
    | (for example a title made only of emoji). Unique suffixes still apply:
    | untitled, untitled-2, untitled-3 ...
    |
    */

    'fallback' => 'untitled',

];
