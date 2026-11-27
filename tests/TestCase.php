<?php

namespace AssetFeed\NovaAiDetector\Tests;

use AssetFeed\NovaAiDetector\FieldServiceProvider;
use AssetFeed\NovaAiDetector\Tests\Support\Post;
use AssetFeed\NovaAiDetector\Tests\Support\PostResource;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Auth\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Laravel\Nova\Nova;
use Laravel\Nova\NovaCoreServiceProvider;
use Orchestra\Testbench\TestCase as Orchestra;

abstract class TestCase extends Orchestra
{
    protected function getPackageProviders($app): array
    {
        return array_filter([
            // Nova is a private package: without it only the parts that do not touch it are tested.
            class_exists(Nova::class) ? \Inertia\ServiceProvider::class : null,
            class_exists(Nova::class) ? NovaCoreServiceProvider::class : null,
            FieldServiceProvider::class,
        ]);
    }

    protected function defineEnvironment($app): void
    {
        $app['config']->set('database.default', 'testing');
        $app['config']->set('cache.default', 'array');
        $app['config']->set('nova-ai-detector.api_key', 'test-key');
        $app['config']->set('nova-ai-detector.endpoint', 'https://detector.test/checks');
        $app['config']->set('app.key', 'base64:'.base64_encode(str_repeat('k', 32)));
    }

    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();

        Schema::create('posts', function (Blueprint $table) {
            $table->id();
            $table->string('title')->nullable();
            $table->text('body')->nullable();
            $table->text('summary')->nullable();
            $table->timestamps();
        });

        if (class_exists(Nova::class)) {
            Nova::auth(fn () => true);
            Nova::$resources = [];
            Nova::resources([PostResource::class, Support\ScopedPostResource::class]);
        }
    }

    protected function makePost(array $attributes = []): Post
    {
        return Post::create($attributes + ['title' => 'T', 'body' => '<p>First paragraph.</p>', 'summary' => 'Short summary']);
    }

    protected function user(): User
    {
        $user = new User();
        $user->forceFill(['id' => 1]);

        return $user;
    }

    /**
     * @return array<string, mixed>  a detector answer with one AI window over the first two lines
     */
    protected function okAnswer(array $overrides = []): array
    {
        return ['success' => true, 'data' => array_replace([
            'status' => 'ok',
            'words' => 120,
            'ai_fraction' => 0.62,
            'unsure_fraction' => 0.1,
            'verdict' => 'AI',
            'windows' => [['paragraphs' => [0, 1], 'words' => 80, 'score' => 0.93, 'verdict' => 'AI']],
        ], $overrides)];
    }
}
