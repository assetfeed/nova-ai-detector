<?php

namespace AssetFeed\NovaAiDetector\Tests\Feature;

use AssetFeed\NovaAiDetector\Tests\TestCase;
use Illuminate\Support\Facades\Http;
use Laravel\Nova\Nova;

class ThrottleTest extends TestCase
{
    protected function defineEnvironment($app): void
    {
        parent::defineEnvironment($app);

        $app['config']->set('nova-ai-detector.throttle', '2,1');
    }

    public function test_the_check_route_is_rate_limited_by_config(): void
    {
        if (! class_exists(Nova::class)) {
            $this->markTestSkipped('laravel/nova is not installed.');
        }

        Http::fake(['*' => Http::response($this->okAnswer())]);
        $post = $this->makePost();
        $url = "/nova-vendor/assetfeed-ai-detector/posts/{$post->id}/body/check";

        $this->actingAs($this->user())->postJson($url)->assertOk();
        $this->actingAs($this->user())->postJson($url)->assertOk();
        $this->actingAs($this->user())->postJson($url)->assertStatus(429);
        Http::assertSentCount(2);
    }
}
