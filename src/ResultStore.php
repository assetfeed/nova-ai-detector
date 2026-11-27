<?php

namespace AssetFeed\NovaAiDetector;

use Illuminate\Contracts\Cache\Factory;
use Illuminate\Contracts\Cache\Repository;
use Illuminate\Database\Eloquent\Model;

/**
 * Keeps the last result of a model attribute in the Laravel cache. The entry holds the sha256 of the text it was
 * made for, so a changed text is told apart from a checked one without any table.
 */
final class ResultStore
{
    public function __construct(private readonly Factory $caches)
    {
    }

    /**
     * What the field shows for the attribute's current text: no check yet, the stored result, or the stored result
     * marked stale (the text changed since: no windows, because their line numbers no longer line up).
     *
     * @return array<string, mixed>
     */
    public function state(Model $model, string $attribute, string $text): array
    {
        $entry = $model->getKey() === null ? null : $this->repository()->get($this->key($model, $attribute));

        if (! is_array($entry) || ! is_array($entry['result'] ?? null) || ! is_string($entry['hash'] ?? null)) {
            return ['status' => 'none', 'windows' => []];
        }

        $state = $entry['result'] + ['windows' => []];
        $state['checked_at'] = $entry['checked_at'] ?? null;
        $state['stale'] = ! hash_equals($entry['hash'], self::hash($text));

        if ($state['stale']) {
            $state['windows'] = [];
        }

        return $state;
    }

    /**
     * @param  array<string, mixed>  $result  the API's data object
     * @return array<string, mixed>  the state of the text it was checked for
     */
    public function put(Model $model, string $attribute, string $text, array $result): array
    {
        $entry = [
            'hash' => self::hash($text),
            'checked_at' => now()->toIso8601String(),
            'result' => $this->only($result),
        ];

        $this->repository()->put($this->key($model, $attribute), $entry, (int) config('nova-ai-detector.cache.ttl', 60 * 60 * 24 * 90));

        return $this->state($model, $attribute, $text);
    }

    public static function hash(string $text): string
    {
        return hash('sha256', $text);
    }

    private function key(Model $model, string $attribute): string
    {
        return config('nova-ai-detector.cache.prefix', 'nova-ai-detector').':'.hash('sha256', $model->getMorphClass().'|'.$model->getKey().'|'.$attribute);
    }

    private function repository(): Repository
    {
        return $this->caches->store(config('nova-ai-detector.cache.store'));
    }

    /**
     * Only what the field uses is kept.
     *
     * @param  array<string, mixed>  $result
     * @return array<string, mixed>
     */
    private function only(array $result): array
    {
        $windows = array_map(static fn ($window) => [
            'paragraphs' => array_values(array_map('intval', (array) ($window['paragraphs'] ?? []))),
            'words' => (int) ($window['words'] ?? 0),
            'score' => isset($window['score']) ? (float) $window['score'] : null,
            'verdict' => (string) ($window['verdict'] ?? ''),
        ], array_values(array_filter((array) ($result['windows'] ?? []), 'is_array')));

        return [
            'status' => (string) ($result['status'] ?? 'ok'),
            'words' => (int) ($result['words'] ?? 0),
            'ai_fraction' => (float) ($result['ai_fraction'] ?? 0),
            'unsure_fraction' => (float) ($result['unsure_fraction'] ?? 0),
            'verdict' => (string) ($result['verdict'] ?? ''),
            'windows' => $windows,
        ];
    }
}
