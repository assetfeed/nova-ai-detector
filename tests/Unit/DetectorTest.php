<?php

namespace AssetFeed\NovaAiDetector\Tests\Unit;

use AssetFeed\NovaAiDetector\Detector;
use AssetFeed\NovaAiDetector\DetectorException;
use AssetFeed\NovaAiDetector\Tests\TestCase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\DataProvider;

class DetectorTest extends TestCase
{
    public function test_it_posts_the_text_with_the_server_key(): void
    {
        Http::fake(['detector.test/*' => Http::response($this->okAnswer())]);

        $data = app(Detector::class)->check("one\ntwo");

        $this->assertSame('ok', $data['status']);
        Http::assertSent(fn (Request $request) => $request->url() === 'https://detector.test/checks'
            && $request->method() === 'POST'
            && $request->header('X-Api-Token') === ['test-key']
            && $request['text'] === "one\ntwo");
    }

    public function test_a_rejected_key_is_reported_with_the_known_message(): void
    {
        Http::fake(['*' => Http::response(['success' => false, 'error' => ['message' => 'nope']], 401)]);

        try {
            app(Detector::class)->check('text');
            $this->fail('No exception');
        } catch (DetectorException $e) {
            $this->assertSame(401, $e->status);
            $this->assertSame(Detector::ERRORS[401], $e->getMessage());
        }
    }

    public function test_no_credits_is_reported(): void
    {
        Http::fake(['*' => Http::response(['success' => false], 402)]);

        $this->expectExceptionObject(new DetectorException(402, Detector::ERRORS[402]));

        app(Detector::class)->check('text');
    }

    public function test_a_missing_key_does_not_call_the_api(): void
    {
        config(['nova-ai-detector.api_key' => null]);
        Http::fake();

        try {
            app(Detector::class)->check('text');
            $this->fail('No exception');
        } catch (DetectorException $e) {
            $this->assertSame(401, $e->status);
        }

        Http::assertNothingSent();
    }

    public function test_an_unknown_failure_uses_the_api_message_or_the_generic_one(): void
    {
        Http::fake(['*' => Http::sequence()
            ->push(['success' => false, 'error' => ['message' => 'Boom']], 500)
            ->push('<html>', 502)]);

        try {
            app(Detector::class)->check('text');
            $this->fail('No exception');
        } catch (DetectorException $e) {
            $this->assertSame('Boom', $e->getMessage());
        }

        try {
            app(Detector::class)->check('text');
            $this->fail('No exception');
        } catch (DetectorException $e) {
            $this->assertSame(Detector::UNREACHABLE, $e->getMessage());
        }
    }

    public function test_a_connection_failure_is_reported(): void
    {
        Http::fake(fn () => throw new ConnectionException('down'));

        try {
            app(Detector::class)->check('text');
            $this->fail('No exception');
        } catch (DetectorException $e) {
            $this->assertSame(0, $e->status);
            $this->assertSame(Detector::UNREACHABLE, $e->getMessage());
        }
    }

    public function test_redirects_are_not_followed(): void
    {
        Http::fake(['*' => Http::response('', 302, ['Location' => 'https://evil.test/'])]);

        try {
            app(Detector::class)->check('text');
            $this->fail('No exception');
        } catch (DetectorException $e) {
            $this->assertSame(302, $e->status);
        }

        Http::assertSentCount(1);
    }

    #[DataProvider('badEndpoints')]
    public function test_an_insecure_or_malformed_endpoint_is_refused_before_anything_is_sent(string $endpoint): void
    {
        config(['nova-ai-detector.endpoint' => $endpoint]);
        Http::fake();

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('must be an https URL');

        try {
            app(Detector::class)->check('text');
        } finally {
            Http::assertNothingSent();
        }
    }

    public static function badEndpoints(): array
    {
        return [['http://detector.example.com/checks'], ['ftp://localhost/'], ['detector.example.com'], [''], ['http://localhost.evil.com/']];
    }

    #[DataProvider('goodEndpoints')]
    public function test_https_and_local_http_endpoints_are_accepted(string $endpoint): void
    {
        config(['nova-ai-detector.endpoint' => $endpoint]);
        Http::fake(['*' => Http::response($this->okAnswer())]);

        $this->assertSame('ok', app(Detector::class)->check('text')['status']);
    }

    public static function goodEndpoints(): array
    {
        return [['https://api.assetfeed.com/api/v1/ai-detector/checks'], ['http://127.0.0.1:8791/'], ['http://localhost/checks']];
    }
}
