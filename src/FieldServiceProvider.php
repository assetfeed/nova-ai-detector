<?php

namespace AssetFeed\NovaAiDetector;

use AssetFeed\NovaAiDetector\Http\Controllers\CheckController;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Laravel\Nova\Events\ServingNova;
use Laravel\Nova\Http\Middleware\Authorize;
use Laravel\Nova\Nova;

class FieldServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/nova-ai-detector.php', 'nova-ai-detector');
    }

    public function boot(): void
    {
        $this->publishes([__DIR__.'/../config/nova-ai-detector.php' => config_path('nova-ai-detector.php')], 'nova-ai-detector-config');

        if (! class_exists(Nova::class)) {
            return;
        }

        $this->app->booted(function () {
            $this->routes();
        });

        Nova::serving(function (ServingNova $event) {
            Nova::script('assetfeed-nova-ai-detector', __DIR__.'/../dist/js/field.js');
            Nova::style('assetfeed-nova-ai-detector', __DIR__.'/../dist/css/field.css');

            $file = __DIR__.'/../resources/lang/'.app()->getLocale().'.json';

            Nova::translations(is_readable($file) ? $file : __DIR__.'/../resources/lang/en.json');
        });
    }

    protected function routes(): void
    {
        if ($this->app->routesAreCached()) {
            return;
        }

        $middleware = ['nova:api', Authorize::class];

        if ($throttle = config('nova-ai-detector.throttle')) {
            $middleware[] = 'throttle:'.$throttle;
        }

        Route::middleware($middleware)
            ->prefix('nova-vendor/assetfeed-ai-detector')
            ->group(function () {
                Route::post('{resource}/{resourceId}/{attribute}/check', CheckController::class)->name('assetfeed-ai-detector.check');
            });
    }
}
