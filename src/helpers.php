<?php

declare(strict_types=1);

use AsimCreative\UrduSlug\Slugger;

if (! function_exists('urdu_slug')) {
    /**
     * Slug from an Urdu, English or mixed title: urdu_slug('پاکستان زندہ باد') === 'pakistan-zinda-baad'.
     */
    function urdu_slug(string $title, ?string $separator = null, ?int $maxLength = null): string
    {
        return app(Slugger::class)->slug($title, $separator, $maxLength);
    }
}
