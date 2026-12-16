<?php

declare(strict_types=1);

namespace AsimCreative\UrduSlug\Tests;

use AsimCreative\UrduSlug\Slugger;
use AsimCreative\UrduSlug\Transliterator;
use AsimCreative\UrduSlug\UrduSlugServiceProvider;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Schema;
use Orchestra\Testbench\TestCase as Orchestra;

abstract class TestCase extends Orchestra
{
    /**
     * @param  Application  $app
     * @return array<int, class-string>
     */
    protected function getPackageProviders($app): array
    {
        return [UrduSlugServiceProvider::class];
    }

    /**
     * @param  Application  $app
     * @return array<string, class-string>
     */
    protected function getPackageAliases($app): array
    {
        return ['UrduSlug' => \AsimCreative\UrduSlug\Facades\UrduSlug::class];
    }

    /**
     * @param  Application  $app
     */
    protected function defineEnvironment($app): void
    {
        $app['config']->set('database.default', 'testing');
    }

    protected function defineDatabaseMigrations(): void
    {
        Schema::create('posts', static function (Blueprint $table): void {
            $table->id();
            $table->string('title')->nullable();
            $table->string('subtitle')->nullable();
            $table->string('slug')->nullable();
            $table->unsignedInteger('site_id')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        $this->beforeApplicationDestroyed(static fn () => Schema::dropIfExists('posts'));
    }

    /**
     * Apply config changes and rebuild the singletons that read them.
     *
     * @param  array<string, mixed>  $config
     */
    protected function configure(array $config): Slugger
    {
        foreach ($config as $key => $value) {
            $this->app['config']->set("urdu-slug.{$key}", $value);
        }

        $this->app->forgetInstance(Transliterator::class);
        $this->app->forgetInstance(Slugger::class);

        return $this->app->make(Slugger::class);
    }
}
