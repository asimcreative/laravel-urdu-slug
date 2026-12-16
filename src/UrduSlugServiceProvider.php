<?php

declare(strict_types=1);

namespace AsimCreative\UrduSlug;

use Illuminate\Contracts\Foundation\Application;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Illuminate\Support\Stringable;

class UrduSlugServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/urdu-slug.php', 'urdu-slug');

        $this->app->singleton(Transliterator::class, static function (Application $app): Transliterator {
            $config = $app['config']->get('urdu-slug', []);

            return Transliterator::make(
                (array) ($config['words'] ?? []),
                (bool) ($config['dictionary'] ?? true),
                (array) ($config['letters'] ?? []),
            );
        });

        $this->app->singleton(Slugger::class, static function (Application $app): Slugger {
            $config = $app['config']->get('urdu-slug', []);
            $maxLength = $config['max_length'] ?? null;

            return new Slugger(
                $app->make(Transliterator::class),
                (string) ($config['separator'] ?? '-'),
                $maxLength === null ? null : (int) $maxLength,
            );
        });

        $this->app->alias(Slugger::class, 'urdu-slug');
    }

    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->publishes([
                __DIR__.'/../config/urdu-slug.php' => $this->app->configPath('urdu-slug.php'),
            ], 'urdu-slug-config');
        }

        $this->registerMacros();
    }

    protected function registerMacros(): void
    {
        if (! Str::hasMacro('urduSlug')) {
            Str::macro('urduSlug', static function (string $title, ?string $separator = null, ?int $maxLength = null): string {
                return app(Slugger::class)->slug($title, $separator, $maxLength);
            });
        }

        if (! Str::hasMacro('transliterateUrdu')) {
            Str::macro('transliterateUrdu', static function (string $text): string {
                return app(Slugger::class)->transliterate($text);
            });
        }

        if (! Stringable::hasMacro('urduSlug')) {
            Stringable::macro('urduSlug', function (?string $separator = null, ?int $maxLength = null): Stringable {
                /** @var Stringable $this */
                return new Stringable(app(Slugger::class)->slug((string) $this, $separator, $maxLength));
            });
        }

        if (! Stringable::hasMacro('transliterateUrdu')) {
            Stringable::macro('transliterateUrdu', function (): Stringable {
                /** @var Stringable $this */
                return new Stringable(app(Slugger::class)->transliterate((string) $this));
            });
        }
    }
}
