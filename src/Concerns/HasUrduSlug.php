<?php

declare(strict_types=1);

namespace AsimCreative\UrduSlug\Concerns;

use AsimCreative\UrduSlug\Slugger;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletingScope;

/**
 * Fills a unique slug column from an Urdu, English or mixed title when the
 * model is saved.
 *
 * Optional properties on the model:
 *
 *   protected string|array $urduSlugFrom = 'title';   // column(s) to build the slug from
 *   protected string $urduSlugColumn = 'slug';        // column to store it in
 *   protected array $urduSlugScope = [];              // unique per these columns, e.g. ['site_id']
 *   protected bool $urduSlugOnUpdate = false;         // rebuild when the title changes
 *   protected ?string $urduSlugSeparator = null;      // defaults to the config value
 *   protected ?int $urduSlugMaxLength = null;         // defaults to the config value
 *
 * @mixin Model
 */
trait HasUrduSlug
{
    public static function bootHasUrduSlug(): void
    {
        static::saving(static function (Model $model): void {
            /** @var Model&HasUrduSlug $model */
            $model->fillUrduSlug();
        });
    }

    /**
     * Set the slug column if it needs a value. Called automatically on save.
     */
    public function fillUrduSlug(): void
    {
        $column = $this->urduSlugColumn();
        $current = (string) $this->getAttribute($column);

        // A slug typed in by hand is kept, but cleaned and made unique. One with
        // no usable characters (only symbols or emoji) counts as empty.
        if ($current !== '' && $this->isDirty($column)) {
            $clean = $this->urduSlugger()->slug($current, $this->urduSlugSeparator(), $this->urduSlugMaxLength());

            $this->setAttribute($column, $clean === '' ? $this->buildUrduSlug() : $this->uniqueUrduSlug($clean));

            return;
        }

        if ($current !== '' && ! ($this->urduSlugOnUpdate() && $this->isDirty($this->urduSlugSourceColumns()))) {
            $scope = $this->urduSlugScopeColumns();

            // Moved to another site, category ...: the slug may be in use there.
            if ($scope !== [] && $this->isDirty($scope)) {
                $this->setAttribute($column, $this->uniqueUrduSlug($current));
            }

            return;
        }

        $this->setAttribute($column, $this->buildUrduSlug());
    }

    /**
     * Build a fresh, unique slug from the source column(s).
     */
    public function buildUrduSlug(): string
    {
        $slug = $this->urduSlugger()->slug(
            $this->urduSlugSourceText(),
            $this->urduSlugSeparator(),
            $this->urduSlugMaxLength(),
        );

        if ($slug === '') {
            $slug = $this->urduSlugger()->slug(
                (string) config('urdu-slug.fallback', 'untitled'),
                $this->urduSlugSeparator(),
            );
        }

        return $this->uniqueUrduSlug($slug);
    }

    /**
     * The text the slug is built from. Override for custom sources.
     */
    public function urduSlugSourceText(): string
    {
        $parts = array_map(
            fn (string $column): string => trim((string) $this->getAttribute($column)),
            $this->urduSlugSourceColumns(),
        );

        return implode(' ', array_filter($parts, static fn (string $part): bool => $part !== ''));
    }

    /**
     * Add -2, -3 ... until the slug is not used by another row.
     */
    public function uniqueUrduSlug(string $slug): string
    {
        $separator = $this->urduSlugSeparator();
        $column = $this->urduSlugColumn();

        // LIKE wildcards in the slug (the "_" separator) only widen the
        // match; the exact comparison happens below, in PHP.
        $taken = $this->urduSlugQuery()
            ->where($column, 'like', $slug.'%')
            ->pluck($column)
            ->map(static fn ($value): string => (string) $value)
            ->flip();

        if (! $taken->has($slug)) {
            return $slug;
        }

        $maxLength = $this->urduSlugMaxLength();

        for ($n = 2; ; $n++) {
            $suffix = $separator.$n;
            $base = $maxLength !== null
                ? Slugger::limit($slug, max(1, $maxLength - strlen($suffix)), $separator)
                : $slug;
            $candidate = $base.$suffix;

            // A candidate shortened to fit the max length may no longer
            // start with $slug, so the rows loaded above do not cover it.
            $isTaken = str_starts_with($candidate, $slug)
                ? $taken->has($candidate)
                : $this->urduSlugQuery()->where($column, $candidate)->exists();

            if (! $isTaken) {
                return $candidate;
            }
        }
    }

    /**
     * Rows the new slug must not clash with.
     */
    protected function urduSlugQuery(): Builder
    {
        $query = static::query()->withoutGlobalScope(SoftDeletingScope::class);

        if ($this->exists) {
            $query->whereKeyNot($this->getKey());
        }

        foreach ($this->urduSlugScopeColumns() as $scope) {
            $value = $this->getAttribute($scope);
            $value === null ? $query->whereNull($scope) : $query->where($scope, $value);
        }

        return $query;
    }

    /**
     * Find a model by its slug.
     */
    public static function findBySlug(string $slug): ?static
    {
        $model = new static;

        return static::query()->where($model->urduSlugColumn(), $slug)->first();
    }

    /**
     * Find a model by its slug or throw a ModelNotFoundException (404 in a request).
     */
    public static function findBySlugOrFail(string $slug): static
    {
        $model = new static;

        return static::query()->where($model->urduSlugColumn(), $slug)->firstOrFail();
    }

    public function urduSlugColumn(): string
    {
        return property_exists($this, 'urduSlugColumn') ? $this->urduSlugColumn : 'slug';
    }

    /**
     * @return list<string>
     */
    public function urduSlugSourceColumns(): array
    {
        $from = property_exists($this, 'urduSlugFrom') ? $this->urduSlugFrom : 'title';

        return array_values((array) $from);
    }

    /**
     * @return list<string>
     */
    public function urduSlugScopeColumns(): array
    {
        return property_exists($this, 'urduSlugScope') ? array_values((array) $this->urduSlugScope) : [];
    }

    public function urduSlugOnUpdate(): bool
    {
        return property_exists($this, 'urduSlugOnUpdate') && $this->urduSlugOnUpdate;
    }

    public function urduSlugSeparator(): string
    {
        $separator = property_exists($this, 'urduSlugSeparator') ? $this->urduSlugSeparator : null;

        return $separator ?? $this->urduSlugger()->separator();
    }

    public function urduSlugMaxLength(): ?int
    {
        $max = property_exists($this, 'urduSlugMaxLength') ? $this->urduSlugMaxLength : null;

        return $max ?? $this->urduSlugger()->maxLength();
    }

    protected function urduSlugger(): Slugger
    {
        return app(Slugger::class);
    }
}
