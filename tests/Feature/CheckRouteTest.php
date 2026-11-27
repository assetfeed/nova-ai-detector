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
            ->postJson($this->url($post->id))
            ->assertOk()
            ->assertJsonPath('status', 'ok')
            ->assertJsonPath('stale', false)
            ->assertJsonPath('windows.0.paragraphs', [0, 1]);

        Http::assertSent(fn (Request $request) => $request->header('X-Api-Token') === ['test-key'] && $request['text'] === 'First paragraph.');
        $this->assertFalse(app(ResultStore::class)->state($post, 'posts:body', $post->body)['stale']);
    }

    public function test_a_second_visit_gets_the_stored_result_and_an_edit_makes_it_stale(): void
    {
        Http::fake(['*' => Http::response($this->okAnswer())]);
        $post = $this->makePost();

        $this->actingAs($this->user())->postJson($this->url($post->id))->assertOk();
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
        $this->actingAs($this->user())->postJson($this->url($post->id))
            ->assertStatus(422)->assertJson(['message' => Detector::ERRORS[401], 'code' => 401]);

        $this->actingAs($this->user())->postJson($this->url($post->id))
            ->assertStatus(422)->assertJson(['message' => Detector::ERRORS[402], 'code' => 402]);

        $this->assertSame('none', app(ResultStore::class)->state($post, 'posts:body', $post->body)['status']);
    }

    public function test_a_field_the_user_cannot_see_or_an_unknown_one_is_not_found(): void
    {
        Http::fake();
        $post = $this->makePost();
        $_SERVER['SEE_SUMMARY'] = false;

        $this->actingAs($this->user())->postJson($this->url($post->id, 'summary'))->assertNotFound();
        $this->actingAs($this->user())->postJson($this->url($post->id, 'title'))->assertNotFound();
        $this->actingAs($this->user())->postJson($this->url(999))->assertNotFound();
        Http::assertNothingSent();
    }

    public function test_the_text_sent_to_the_detector_is_built_from_the_record_not_the_request(): void
    {
        Http::fake(['*' => Http::response($this->okAnswer())]);
        $post = $this->makePost(['body' => '<h2>Title</h2><p>One<br>two  words</p><ul><li>Item<ul><li>Inner</li></ul></li></ul>']);

        $response = $this->actingAs($this->user())->postJson($this->url($post->id), ['lines' => ['spend my credits'], 'text' => 'evil'])->assertOk();

        Http::assertSent(fn (Request $request) => $request['text'] === "Title\nOne two words\nItem\nInner");
        $response->assertJsonPath('lines', ['Title', 'One two words', 'Item', 'Inner']);
    }

    public function test_a_text_over_the_size_cap_is_refused_without_a_request(): void
    {
        Http::fake();
        config(['nova-ai-detector.limits.chars' => 20]);
        $post = $this->makePost(['body' => '<p>'.str_repeat('word ', 10).'</p>']);

        $this->actingAs($this->user())->postJson($this->url($post->id))->assertStatus(422)->assertJson(['code' => 413]);
        Http::assertNothingSent();
    }

    public function test_a_record_the_resources_detail_query_scopes_out_is_not_found(): void
    {
        Http::fake(['*' => Http::response($this->okAnswer())]);
        $hidden = $this->makePost(['title' => 'hidden']);
        $shown = $this->makePost(['title' => 'shown']);

        $this->actingAs($this->user())->postJson("/nova-vendor/assetfeed-ai-detector/scoped-posts/{$hidden->id}/body/check")->assertNotFound();
        $this->actingAs($this->user())->postJson("/nova-vendor/assetfeed-ai-detector/scoped-posts/{$shown->id}/body/check")->assertOk();
        // The unscoped resource still shows the hidden record: the 404 above is the scope's doing.
        $this->actingAs($this->user())->postJson($this->url($hidden->id))->assertOk();
        Http::assertSentCount(2);
    }

    public function test_two_resources_over_one_attribute_keep_their_own_results(): void
    {
        Http::fake(['*' => Http::response($this->okAnswer())]);
        $post = $this->makePost();

        $this->actingAs($this->user())->postJson($this->url($post->id))->assertOk();

        $state = fn (string $resource) => collect($this->actingAs($this->user())->getJson("/nova-api/{$resource}/{$post->id}")->json('resource.fields'))->firstWhere('attribute', 'body')['aiState'];

        $this->assertSame('ok', $state('posts')['status']);
        $this->assertSame('none', $state('scoped-posts')['status']);
        $this->assertSame(['First paragraph.'], $state('posts')['lines']);
    }

    public function test_guests_are_refused(): void
    {
        Http::fake();
        $post = $this->makePost();

        $this->postJson($this->url($post->id))->assertUnauthorized();
        Http::assertNothingSent();
    }
}
