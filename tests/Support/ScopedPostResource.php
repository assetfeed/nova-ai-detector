<?php

namespace AssetFeed\NovaAiDetector\Tests\Support;

use AssetFeed\NovaAiDetector\AiDetection;
use Laravel\Nova\Fields\ID;
use Laravel\Nova\Http\Requests\NovaRequest;
use Laravel\Nova\Resource;

class ScopedPostResource extends Resource
{
    public static $model = Post::class;

    public static function uriKey(): string
    {
        return 'scoped-posts';
    }

    public static function detailQuery(NovaRequest $request, $query)
    {
        return $query->where('title', '!=', 'hidden');
    }

    public function fields(NovaRequest $request): array
    {
        return [ID::make(), AiDetection::make('Body')];
    }
}
