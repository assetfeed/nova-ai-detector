<?php

namespace AssetFeed\NovaAiDetector;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

/**
 * Calls the AssetFeed AI detector API with the key from the server's config.
 */
final class Detector
{
    public const ERRORS = [
        401 => 'The AI check needs a valid AssetFeed API key.',
        402 => 'Not enough credits for this check.',
        429 => 'Too many checks at once. Try again in a minute.',
        503 => 'The detector is busy, try again in a minute.',
    ];

    public const UNREACHABLE = 'Could not reach the AI detector.';

    /**
     * @param  string  $text  one line per block of the text
     * @return array{status: string, words?: int, ai_fraction?: float, unsure_fraction?: float, verdict?: string, windows?: list<array<string, mixed>>}
     *
     * @throws DetectorException
     */
    public function check(string $text): array
    {
        $key = (string) config('nova-ai-detector.api_key');

        if ($key === '') {
            throw new DetectorException(401, self::ERRORS[401]);
        }

        try {
            $response = Http::withHeaders(['X-Api-Token' => $key])
                ->acceptJson()
                ->asJson()
                ->timeout((int) config('nova-ai-detector.timeout', 60))
                ->post((string) config('nova-ai-detector.endpoint'), ['text' => $text]);
        } catch (ConnectionException) {
            throw new DetectorException(0, self::UNREACHABLE);
        }

        $body = $response->json();
        $data = is_array($body) ? ($body['data'] ?? null) : null;

        if (! $response->successful() || ! is_array($body) || ($body['success'] ?? false) !== true || ! is_array($data) || ! isset($data['status'])) {
            $status = $response->status();
            $reason = is_array($body) ? ($body['error']['message'] ?? $body['message'] ?? null) : null;

            throw new DetectorException($status, self::ERRORS[$status] ?? (is_string($reason) && $reason !== '' ? $reason : self::UNREACHABLE));
        }

        return $data;
    }
}
