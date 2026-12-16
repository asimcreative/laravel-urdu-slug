<?php

declare(strict_types=1);

namespace AsimCreative\UrduSlug\Tests\Fixtures;

use AsimCreative\UrduSlug\Concerns\HasUrduSlug;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Post extends Model
{
    use HasUrduSlug;
    use SoftDeletes;

    protected $table = 'posts';

    protected $guarded = [];
}
