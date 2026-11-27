<!-- DRAFT: copy review pending -->
# AI detector for Laravel Nova

A Nova field that checks a text attribute for AI-written passages with the [AssetFeed AI content detector](https://assetfeed.com/ai-content-detector) and marks them on the detail page.

![The field on a Nova detail page](docs/screenshot.png)

![The same in dark mode](docs/screenshot-dark.png)

- an orange bar for likely AI, amber for unsure, green for likely human;
- a tint behind the passages the detector is most sure about;
- a card with the verdict, word count and score when you hover a passage;
- a bar under the text with the share of AI text, a switch between highlights, side bars only and no marks, and a Recheck button.

The check runs on your server. The API key never reaches the browser. The last result is kept in the Laravel cache, so no migration is needed; if the text is edited after a check, the field says so and asks for a recheck.

## Install

```bash
composer require assetfeed/nova-ai-detector
```

Requires PHP 8.1+, Laravel 10, 11 or 12 and Nova 4 or 5. The service provider is discovered automatically.

## Configure

Get a key at [assetfeed.com/api-keys](https://assetfeed.com/api-keys) and put it in `.env`:

```
ASSETFEED_API_KEY=your-key
```

Optionally publish the config (endpoint, timeout, cache store and TTL, limits):

```bash
php artisan vendor:publish --tag=nova-ai-detector-config
```

Laravel Telescope records outgoing HTTP request headers, so the `X-Api-Token` header of a check may appear in its entries.

Results live in the cache store from `nova-ai-detector.cache.store` (the default store when null). Use a persistent store, not `array`. Checks made with a key are not saved to a check history on AssetFeed's side.

## Use

```php
use AssetFeed\NovaAiDetector\AiDetection;

public function fields(NovaRequest $request): array
{
    return [
        AiDetection::make('Body'),                    // the attribute holds HTML
        AiDetection::make('Notes')->plainText(),      // the attribute holds plain text
    ];
}
```

The field shows on the detail page only. The HTML is cleaned in the browser before it is shown (scripts, styles, images and all attributes are dropped). Whoever may view the resource and see the field may run a check; each check uses credits of the key's account. Texts are English only, from about 50 words.

## Build the assets

`dist/` is committed. To rebuild after changing `resources/js`: `npm install && npm run build`. Tests: `composer test` and `npm test`.

## Related

JS plugins for TinyMCE and HugeRTE: [assetfeed/ai-detector-plugins](https://github.com/assetfeed/ai-detector-plugins).

MIT licence.
