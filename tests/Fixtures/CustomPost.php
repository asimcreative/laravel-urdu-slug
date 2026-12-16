<?php

declare(strict_types=1);

namespace AsimCreative\UrduSlug\Tests\Fixtures;

use AsimCreative\UrduSlug\Concerns\HasUrduSlug;
use Illuminate\Database\Eloquent\Model;

class CustomPost extends Model
{
    use HasUrduSlug;

    protected $table = 'posts';

    protected $guarded = [];

    /** @var list<string> */
    protected array $urduSlugFrom = ['title', 'subtitle'];

    /** @var list<string> */
    protected array $urduSlugScope = ['site_id'];

    protected bool $urduSlugOnUpdate = true;

    protected ?string $urduSlugSeparator = '_';

    protected ?int $urduSlugMaxLength = 20;
}
