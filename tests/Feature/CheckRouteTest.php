<?php

namespace AssetFeed\NovaAiDetector\Tests\Feature;

use AssetFeed\NovaAiDetector\Detector;
use AssetFeed\NovaAiDetector\ResultStore;
use AssetFeed\NovaAiDetector\Tests\TestCase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Laravel\Nova\Nova;

/**
 * The route goes through Nova's request, resource lookup and authorization, so it runs only where Nova is installed.
 */
class CheckRouteTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        if (! class_exists(Nova::class)) {
            $this->markTestSkipped('laravel/nova is not installed.');
        }

        unset($_SERVER['SEE_SUMMARY']);
    }

    private function url(int $id, string $attribute = 'body'): string
    {
        return "/nova-vendor/assetfeed-ai-detector/posts/{$id}/{$attribute}/check";
    }

    public function test_it_checks_stores_and_returns_the_state(): void
    {
        Http::fake(['detector.test/*' => Http::response($this->okAnswer())]);
        $post = $this->makePost();

        $this->actingAs($this->user())
            ->postJson($this->url($post->id), ['lines' => ['First paragraph.']])
            ->assertOk()
            ->assertJsonPath('status', 'ok')
            ->assertJsonPath('stale', false)
            ->assertJsonPath('windows.0.paragraphs', [0, 1]);

        Http::assertSent(fn (Request $request) => $request->header('X-Api-Token') === ['test-key'] && $request['text'] === 'First paragraph.');
        $this->assertFalse(app(ResultStore::class)->state($post, 'body', $post->body)['stale']);
    }

    public function test_a_second_visit_gets_the_stored_result_and_an_edit_makes_it_stale(): void
    {
        Http::fake(['*' => Http::response($this->okAnswer())]);
        $post = $this->makePost();

        $this->actingAs($this->user())->postJson($this->url($post->id), ['lines' => ['First paragraph.']])->assertOk();
        Http::assertSentCount(1);

        $field = fn () => $this->actingAs($this->user())->getJson("/nova-api/posts/{$post->id}")->assertOk()->json('resource.fields');
        $body = collect($field())->firstWhere('attribute', 'body');

        $this->assertSame('ok', $body['aiState']['status']);
        $this->assertFalse($body['aiState']['stale']);
        $this->assertSame('ai-detection', $body['component']);

        $post->update(['body' => '<p>Edited.</p>']);
        $body = collect($field())->firstWhere('attribute', 'body');

        $this->assertTrue($body['aiState']['stale']);
        $this->assertSame([], $body['aiState']['windows']);
        Http::assertSentCount(1);
    }

    public function test_upstream_401_and_402_come_back_as_422_with_a_message(): void
    {
        $post = $this->makePost();

        Http::fake(['*' => Http::sequence()->push(['success' => false], 401)->push(['success' => false], 402)]);
        $this->actingAs($this->user())->postJson($this->url($post->id), ['lines' => ['x']])
            ->assertStatus(422)->assertJson(['message' => Detector::ERRORS[401], 'code' => 401]);

        $this->actingAs($this->user())->postJson($this->url($post->id), ['lines' => ['x']])
            ->assertStatus(422)->assertJson(['message' => Detector::ERRORS[402], 'code' => 402]);

        $this->assertSame('none', app(ResultStore::class)->state($post, 'body', $post->body)['status']);
    }

    public function test_a_field_the_user_cannot_see_or_an_unknown_one_is_not_found(): void
    {
        Http::fake();
        $post = $this->makePost();
        $_SERVER['SEE_SUMMARY'] = false;

        $this->actingAs($this->user())->postJson($this->url($post->id, 'summary'), ['lines' => ['x']])->assertNotFound();
        $this->actingAs($this->user())->postJson($this->url($post->id, 'title'), ['lines' => ['x']])->assertNotFound();
        $this->actingAs($this->user())->postJson($this->url(999), ['lines' => ['x']])->assertNotFound();
        Http::assertNothingSent();
    }

    public function test_lines_are_validated(): void
    {
        Http::fake();
        $post = $this->makePost();

        $this->actingAs($this->user())->postJson($this->url($post->id), [])->assertStatus(422);
        $this->actingAs($this->user())->postJson($this->url($post->id), ['lines' => [str_repeat('a', 20001)]])->assertStatus(422);
        Http::assertNothingSent();
    }

    public function test_guests_are_refused(): void
    {
        Http::fake();
        $post = $this->makePost();

        $this->postJson($this->url($post->id), ['lines' => ['x']])->assertUnauthorized();
        Http::assertNothingSent();
    }
}
