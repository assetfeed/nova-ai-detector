<?php

namespace AssetFeed\NovaAiDetector;

use Illuminate\Database\Eloquent\Model;
use Laravel\Nova\Fields\Field;

/**
 * A detail-page field that shows a text attribute (HTML, or plain text with plainText()) with the AssetFeed AI
 * detector's marks and a bar with a Recheck button.
 *
 *     AiDetection::make('Body')
 */
class AiDetection extends Field
{
    public $component = 'ai-detection';

    /**
     * @param  string  $name
     * @param  string|callable|null  $attribute
     * @param  (callable(mixed, mixed, ?string): mixed)|null  $resolveCallback
     */
    public function __construct($name, $attribute = null, ?callable $resolveCallback = null)
    {
        parent::__construct($name, $attribute, $resolveCallback);

        $this->onlyOnDetail();
        $this->withMeta(['plainText' => false, 'aiState' => ['status' => 'none', 'windows' => []]]);
    }

    /**
     * The attribute is plain text: its lines become paragraphs, markup is shown as typed.
     */
    public function plainText(bool $value = true): static
    {
        return $this->withMeta(['plainText' => $value]);
    }

    /**
     * @param  mixed  $resource
     * @param  string|null  $attribute
     */
    public function resolve($resource, $attribute = null): void
    {
        parent::resolve($resource, $attribute);

        if ($resource instanceof Model) {
            $this->withMeta(['aiState' => app(ResultStore::class)->state($resource, $this->attribute, (string) $this->value)]);
        }
    }

    /**
     * The text the stored result is compared with: the resolved value as shown.
     */
    public function textValue(): string
    {
        return (string) $this->value;
    }
}
