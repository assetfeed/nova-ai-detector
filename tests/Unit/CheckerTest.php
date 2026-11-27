<?php

namespace AssetFeed\NovaAiDetector\Tests\Unit;

use AssetFeed\NovaAiDetector\Checker;
use AssetFeed\NovaAiDetector\ResultStore;
use AssetFeed\NovaAiDetector\Tests\TestCase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

class CheckerTest extends TestCase
{
    public function test_a_check_is_stored_and_shown_for_the_same_text(): void
    {
        Http::fake(['*' => Http::response($this->okAnswer())]);
        $post = $this->makePost();

        $state = app(Checker::class)->run($post, 'body', $post->body, ['First', '', ' Second ']);

        $this->assertSame('ok', $state['status']);
        $this->assertFalse($state['stale']);
        $this->assertSame(0.62, $state['ai_fraction']);
        $this->assertCount(1, $state['windows']);
        $this->assertNotNull($state['checked_at']);
        Http::assertSent(fn (Request $request) => $request['text'] === "First\nSecond");

        $again = app(ResultStore::class)->state($post, 'body', $post->body);

        $this->assertSame($state, $again);
        Http::assertSentCount(1);
    }

    public function test_an_edited_text_is_stale_without_windows(): void
    {
        Http::fake(['*' => Http::response($this->okAnswer())]);
        $post = $this->makePost();

        app(Checker::class)->run($post, 'body', $post->body, ['First paragraph.']);

        $state = app(ResultStore::class)->state($post, 'body', '<p>Edited.</p>');

        $this->assertTrue($state['stale']);
        $this->assertSame('ok', $state['status']);
        $this->assertSame([], $state['windows']);
    }

    public function test_attributes_and_models_do_not_share_results(): void
    {
        Http::fake(['*' => Http::response($this->okAnswer())]);
        $first = $this->makePost();
        $second = $this->makePost();

        app(Checker::class)->run($first, 'body', 'text', ['text']);

        $this->assertSame('none', app(ResultStore::class)->state($first, 'summary', 'text')['status']);
        $this->assertSame('none', app(ResultStore::class)->state($second, 'body', 'text')['status']);
    }

    public function test_empty_lines_give_too_short_without_a_request(): void
    {
        Http::fake();
        $post = $this->makePost(['body' => '']);

        $state = app(Checker::class)->run($post, 'body', '', ['', '  ']);

        $this->assertSame('too_short', $state['status']);
        Http::assertNothingSent();
    }

    public function test_only_the_known_fields_of_an_answer_are_kept(): void
    {
        Http::fake(['*' => Http::response($this->okAnswer(['secret' => 'x', 'windows' => [['paragraphs' => ['2'], 'words' => 5, 'score' => 0.4, 'verdict' => 'UNSURE', 'text' => 'leak']]]))]);
        $post = $this->makePost();

        $state = app(Checker::class)->run($post, 'body', $post->body, ['a']);

        $this->assertArrayNotHasKey('secret', $state);
        $this->assertSame([['paragraphs' => [2], 'words' => 5, 'score' => 0.4, 'verdict' => 'UNSURE']], $state['windows']);
    }

    public function test_the_same_attribute_under_two_scopes_keeps_separate_results(): void
    {
        Http::fake(['*' => Http::response($this->okAnswer())]);
        $post = $this->makePost();

        app(Checker::class)->run($post, 'posts:body', 'text', ['text']);

        $this->assertSame('ok', app(ResultStore::class)->state($post, 'posts:body', 'text')['status']);
        $this->assertSame('none', app(ResultStore::class)->state($post, 'drafts:body', 'text')['status']);
    }
}
