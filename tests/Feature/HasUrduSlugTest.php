<?php

declare(strict_types=1);

namespace AsimCreative\UrduSlug\Tests\Feature;

use AsimCreative\UrduSlug\Tests\Fixtures\CustomPost;
use AsimCreative\UrduSlug\Tests\Fixtures\Post;
use AsimCreative\UrduSlug\Tests\TestCase;
use Illuminate\Database\Eloquent\ModelNotFoundException;

class HasUrduSlugTest extends TestCase
{
    public function test_slug_is_filled_on_create(): void
    {
        $post = Post::create(['title' => 'پاکستان زندہ باد']);

        $this->assertSame('pakistan-zinda-baad', $post->slug);
        $this->assertDatabaseHas('posts', ['id' => $post->id, 'slug' => 'pakistan-zinda-baad']);
    }

    public function test_duplicate_titles_get_numbered_slugs(): void
    {
        $slugs = collect(range(1, 4))->map(fn () => Post::create(['title' => 'کراچی کی خبریں'])->slug);

        $this->assertSame([
            'karachi-ki-khabrein',
            'karachi-ki-khabrein-2',
            'karachi-ki-khabrein-3',
            'karachi-ki-khabrein-4',
        ], $slugs->all());
    }

    public function test_numbering_fills_the_first_free_number(): void
    {
        Post::create(['title' => 'لاہور']);
        Post::create(['title' => 'لاہور']);
        $third = Post::create(['title' => 'لاہور']);

        Post::where('slug', 'lahore-2')->forceDelete();

        $this->assertSame('lahore-3', $third->slug);
        $this->assertSame('lahore-2', Post::create(['title' => 'لاہور'])->slug);
    }

    public function test_similar_but_different_slugs_do_not_count_as_taken(): void
    {
        Post::create(['title' => 'Lahore Food']);

        $this->assertSame('lahore', Post::create(['title' => 'لاہور'])->slug);
    }

    public function test_underscore_separator_counts_up_correctly(): void
    {
        $slugs = collect(range(1, 3))->map(fn () => CustomPost::create(['title' => 'جہلم', 'site_id' => 9])->slug);

        $this->assertSame(['jhelum', 'jhelum_2', 'jhelum_3'], $slugs->all());
    }

    public function test_soft_deleted_rows_keep_their_slug(): void
    {
        Post::create(['title' => 'ملتان'])->delete();

        $this->assertSame('multan-2', Post::create(['title' => 'ملتان'])->slug);
    }

    public function test_slug_is_kept_on_update_by_default(): void
    {
        $post = Post::create(['title' => 'پشاور']);
        $post->update(['title' => 'کوئٹہ']);

        $this->assertSame('peshawar', $post->fresh()->slug);
    }

    public function test_saving_again_does_not_add_a_suffix_to_its_own_slug(): void
    {
        $post = Post::create(['title' => 'سوات']);
        $post->slug = 'swat';
        $post->save();

        $this->assertSame('swat', $post->fresh()->slug);
    }

    public function test_a_hand_written_slug_is_cleaned_and_made_unique(): void
    {
        Post::create(['title' => 'Something', 'slug' => 'my-post']);

        $post = Post::create(['title' => 'کچھ بھی', 'slug' => 'My Post!']);

        $this->assertSame('my-post-2', $post->slug);
    }

    public function test_a_hand_written_urdu_slug_is_transliterated(): void
    {
        $post = Post::create(['title' => 'Anything', 'slug' => 'ہنزہ']);

        $this->assertSame('hunza', $post->slug);
    }

    public function test_a_hand_written_slug_without_usable_characters_is_built_from_the_title(): void
    {
        $this->assertSame('murree', Post::create(['title' => 'مری', 'slug' => '🎉'])->slug);
        $this->assertSame('murree-2', Post::create(['title' => 'مری', 'slug' => '---'])->slug);

        $post = Post::create(['title' => 'ہنزہ']);
        $post->update(['slug' => '؟؟']);
        $this->assertSame('hunza', $post->fresh()->slug);
    }

    public function test_clearing_the_slug_rebuilds_it(): void
    {
        $post = Post::create(['title' => 'گوادر']);
        $post->update(['title' => 'گوادر کی بندرگاہ', 'slug' => null]);

        $this->assertSame('gwadar-ki-bandargah', $post->fresh()->slug);
    }

    public function test_empty_titles_use_the_fallback(): void
    {
        $this->assertSame('untitled', Post::create(['title' => '🎉'])->slug);
        $this->assertSame('untitled-2', Post::create(['title' => null])->slug);

        config(['urdu-slug.fallback' => 'بلا عنوان']);
        $this->assertSame('bla-anwan', Post::create(['title' => ''])->slug);
    }

    public function test_find_by_slug(): void
    {
        $post = Post::create(['title' => 'چترال']);

        $this->assertTrue($post->is(Post::findBySlug('chitral')));
        $this->assertNull(Post::findBySlug('missing'));
        $this->assertTrue($post->is(Post::findBySlugOrFail('chitral')));

        $this->expectException(ModelNotFoundException::class);
        Post::findBySlugOrFail('missing');
    }

    public function test_custom_source_columns_separator_and_length(): void
    {
        $post = CustomPost::create(['title' => 'کراچی', 'subtitle' => 'پاکستان کا سب سے بڑا شہر']);

        $this->assertSame('karachi_pakistan_ka', $post->slug);
        $this->assertLessThanOrEqual(20, strlen($post->slug));
    }

    public function test_numbered_suffix_still_fits_the_max_length(): void
    {
        CustomPost::create(['title' => 'کراچی', 'subtitle' => 'پاکستان کا سب سے بڑا شہر']);
        $second = CustomPost::create(['title' => 'کراچی', 'subtitle' => 'پاکستان کا سب سے بڑا شہر']);

        $this->assertSame('karachi_pakistan_2', $second->slug);
        $this->assertLessThanOrEqual(20, strlen($second->slug));
    }

    public function test_a_shortened_numbered_slug_is_checked_against_existing_rows(): void
    {
        // Shortening for the suffix turns "karachi_pakistan_ka" into
        // "karachi_pakistan_2", which does not start with the original slug,
        // so it must still be checked against the table.
        $existing = CustomPost::create(['title' => 'x', 'slug' => 'karachi_pakistan_2']);
        CustomPost::create(['title' => 'کراچی', 'subtitle' => 'پاکستان کا سب سے بڑا شہر']);
        $third = CustomPost::create(['title' => 'کراچی', 'subtitle' => 'پاکستان کا سب سے بڑا شہر']);

        $this->assertSame('karachi_pakistan_2', $existing->slug);
        $this->assertSame('karachi_pakistan_3', $third->slug);
        $this->assertSame(1, CustomPost::where('slug', 'karachi_pakistan_2')->count());
    }

    public function test_slugs_are_unique_per_scope(): void
    {
        $one = CustomPost::create(['title' => 'سکھر', 'site_id' => 1]);
        $two = CustomPost::create(['title' => 'سکھر', 'site_id' => 2]);
        $three = CustomPost::create(['title' => 'سکھر', 'site_id' => 1]);

        $this->assertSame('sukkur', $one->slug);
        $this->assertSame('sukkur', $two->slug);
        $this->assertSame('sukkur_2', $three->slug);
    }

    public function test_a_row_moved_to_another_scope_stays_unique_there(): void
    {
        CustomPost::create(['title' => 'سکھر', 'site_id' => 1]);
        $moved = CustomPost::create(['title' => 'سکھر', 'site_id' => 2]);
        $free = CustomPost::create(['title' => 'مری', 'site_id' => 2]);

        $moved->update(['site_id' => 1]);
        $free->update(['site_id' => 1]);

        $this->assertSame('sukkur_2', $moved->fresh()->slug);
        $this->assertSame('murree', $free->fresh()->slug, 'a slug that is free in the new scope does not change');
    }

    public function test_slug_follows_the_title_when_enabled(): void
    {
        $post = CustomPost::create(['title' => 'مری']);
        $post->update(['title' => 'ہنزہ']);

        $this->assertSame('hunza', $post->fresh()->slug);

        $post->update(['site_id' => 5]);
        $this->assertSame('hunza', $post->fresh()->slug);
    }
}
