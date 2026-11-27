<?php

namespace AssetFeed\NovaAiDetector\Tests\Support;

use AssetFeed\NovaAiDetector\AiDetection;
use Laravel\Nova\Fields\ID;
use Laravel\Nova\Fields\Text;
use Laravel\Nova\Http\Requests\NovaRequest;
use Laravel\Nova\Resource;

class PostResource extends Resource
{
    public static $model = Post::class;

    public static function uriKey(): string
    {
        return 'posts';
    }

    public function fields(NovaRequest $request): array
    {
        return [
            ID::make()->sortable(),
            Text::make('Title'),
            AiDetection::make('Body'),
            AiDetection::make('Summary')->plainText()->canSee(fn () => $_SERVER['SEE_SUMMARY'] ?? true),
        ];
    }
}
