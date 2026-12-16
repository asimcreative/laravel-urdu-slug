<?php

declare(strict_types=1);

namespace AsimCreative\UrduSlug\Facades;

use AsimCreative\UrduSlug\Slugger;
use Illuminate\Support\Facades\Facade;

/**
 * @method static string slug(string $text, ?string $separator = null, ?int $maxLength = null)
 * @method static string transliterate(string $text)
 * @method static string separator()
 * @method static int|null maxLength()
 * @method static \AsimCreative\UrduSlug\Transliterator transliterator()
 *
 * @see Slugger
 */
class UrduSlug extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return Slugger::class;
    }
}
