<?php

namespace AssetFeed\NovaAiDetector;

use Illuminate\Database\Eloquent\Model;

/**
 * One check: the lines the browser built from the shown text go to the detector, the answer is stored against the
 * attribute's current text.
 */
final class Checker
{
    public function __construct(private readonly Detector $detector, private readonly ResultStore $store)
    {
    }

    /**
     * @param  string  $text  the attribute's value as the field resolved it (what the stale state compares with)
     * @param  list<string>  $lines  one line per block, in the order the detector numbers them
     * @return array<string, mixed>
     *
     * @throws DetectorException
     */
    public function run(Model $model, string $attribute, string $text, array $lines): array
    {
        $lines = array_values(array_filter(array_map(static fn ($line) => trim((string) $line), $lines), static fn ($line) => $line !== ''));

        // Nothing to send: the detector's own answer for too little text, without spending a request on it.
        $result = $lines === [] ? ['status' => 'too_short'] : $this->detector->check(implode("\n", $lines));

        return $this->store->put($model, $attribute, $text, $result);
    }
}
